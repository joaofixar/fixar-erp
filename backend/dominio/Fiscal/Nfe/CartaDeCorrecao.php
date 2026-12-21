<?php

namespace Fx\Dominio\Fiscal\Nfe;

use Fx\Framework\Banco\Conexao;
use NFePHP\NFe\Complements;

/**
 * A carta de correção (CC-e) da NF-e autorizada, num passo só: o legado inclui a carta na T199
 * (ven003FormIncluirCCe, ven003/form.php:4930-5040) e depois a transmite (acaoCCe;
 * hardness/carta_correcao/enviar_cce.php e cce.class.php:457-625). O evento vai à Sefaz pela
 * sped-nfe (PortaDaSefaz); cada resposta vira uma linha na T200, como no legado.
 *
 * A carta que a Sefaz não aceitou fica na T199 sem enviar e é reaproveitada na próxima tentativa,
 * com o mesmo sequencial (no legado, a pessoa editava a carta e transmitia de novo).
 */
final class CartaDeCorrecao
{
    public const FALHA = 'Não foi possível ler a nota.';
    public const CANCELADA = 'Esta nota foi cancelada.';
    public const SO_NFE = 'A carta de correção é só da NF-e autorizada.';
    public const TEXTO = 'O texto da correção deve ter de 15 a 1000 caracteres.';
    public const LIMITE = 'A nota fiscal não pode ter mais de 20 cartas de correção.';

    /** Evento registrado e vinculado (135) ou registrado sem vínculo (136). */
    private const ACEITA = array('135', '136');

    /**
     * @param \Closure(array): PortaDaSefaz $porta recebe a empresa (Autorizacao::empresa) e devolve a porta
     * @param string $pasta a pasta nfe da empresa (dados_usuarios/{base}/nfe); vazia = só no banco
     * @return array{ok: bool, mensagem: string}
     */
    public static function enviar(Conexao $banco, string $nota, int $usuario, string $correcao, \Closure $porta, string $pasta): array
    {
        $linhas = $banco->consultar(
            'SELECT T007_Id, T007_Flag_ACP, T007_Flag_Cancelada, T007_Numero_Nota_Fiscal, T007_Numero_Protocolo_Nfe, T007_Chave_Acesso_Nfe,'
            . ' T007_Ambiente_NFe, T007_Empresa_Usuaria_Uf, C004_Nome_Empresa, C004_Cnpj, C004_Certificado_Digital, C004_Senha_Certificados,'
            . ' C004_Flag_Tipo_Preenchimento_Reforma_Tributaria FROM T007 LEFT JOIN C004 ON C004_Id = T007_C004_Id WHERE T007_Id = ?',
            array($nota)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return self::fim(false, self::FALHA);
        }
        $n = $linhas[0];
        if ((string) $n['T007_Flag_Cancelada'] === 'S') {
            return self::fim(false, self::CANCELADA);
        }
        if ((string) $n['T007_Flag_ACP'] !== '6' || trim((string) $n['T007_Numero_Protocolo_Nfe']) === '' || trim((string) $n['T007_Chave_Acesso_Nfe']) === '') {
            return self::fim(false, self::SO_NFE);
        }
        $correcao = Sefaz::semAcento($correcao);
        if (strlen($correcao) < 15 || strlen($correcao) > 1000) {
            return self::fim(false, self::TEXTO);
        }
        $empresa = Autorizacao::empresa($n);
        if ($empresa === null) {
            return self::fim(false, Autorizacao::SEM_CERTIFICADO);
        }
        $carta = self::carta($banco, $nota, $usuario, $correcao);
        if (is_string($carta)) {
            return self::fim(false, $carta);
        }
        [$id, $sequencial] = $carta;
        $chave = (string) $n['T007_Chave_Acesso_Nfe'];
        try {
            $evento = $porta($empresa)->corrigir($chave, $correcao, $sequencial);
        } catch (\Throwable $e) {
            return self::fim(false, 'Sem resposta da Sefaz: ' . $e->getMessage());
        }
        $ret = Sefaz::lerEvento($evento['resposta']);
        $aceita = in_array($ret['cStat'], self::ACEITA, true);
        $proc = $evento['resposta'];
        if ($aceita) {
            try {
                $proc = Complements::toAuthorize($evento['pedido'], $evento['resposta']);
            } catch (\Throwable) {
                $proc = $evento['resposta'];
            }
        }
        $banco->executar('INSERT INTO T200 (T200_T199_Id, T200_C007_Id, T200_Data_Hora_Inclusao, T200_Retorno_XML, T200_Status, T200_Motivo)'
            . ' VALUES (?, ?, NOW(), ?, ?, ?)', array($id, $usuario, $proc, (int) $ret['cStat'], mb_substr($ret['xMotivo'], 0, 255)));
        if (!$aceita) {
            return self::fim(false, 'A Sefaz recusou a carta de correção: ' . $ret['cStat'] . ' - ' . $ret['xMotivo']);
        }
        if ($banco->executar("UPDATE T199 SET T199_Flag_Enviado = 'S' WHERE T199_Id = ?", array($id)) === false) {
            return self::fim(false, 'A Sefaz aceitou a carta de correção (protocolo ' . $ret['nProt'] . '), mas a base não gravou. Avise o suporte.');
        }
        // Onde o cce.class.php do legado grava (getNomeXML('autorizado')).
        self::guardar($pasta, 'cce/autorizado/ID110110' . $chave . str_pad((string) $sequencial, 2, '0', STR_PAD_LEFT) . '_' . $n['T007_Ambiente_NFe'] . '.xml', $proc);
        return self::fim(true, 'Carta de correção ' . $sequencial . ' da nota ' . $n['T007_Numero_Nota_Fiscal'] . ' aceita, protocolo ' . $ret['nProt'] . '.');
    }

    /**
     * A carta que vai: a que ficou sem enviar, com o texto novo, ou uma nova com o próximo sequencial.
     *
     * @return array{0: string, 1: int}|string o id e o sequencial, ou o motivo
     */
    private static function carta(Conexao $banco, string $nota, int $usuario, string $correcao): array|string
    {
        $cartas = $banco->consultar(
            'SELECT T199_Id, T199_Sequencial_Evento, T199_Flag_Enviado FROM T199 WHERE T199_T007_Id = ? ORDER BY T199_Sequencial_Evento DESC',
            array($nota)
        );
        if ($cartas === false) {
            return self::FALHA;
        }
        foreach ($cartas as $c) {
            if ((string) $c['T199_Flag_Enviado'] !== 'S') {
                $id = (string) $c['T199_Id'];
                if ($banco->executar('UPDATE T199 SET T199_Correcao = ?, T199_C007_Id = ?, T199_Data_Hora_Inclusao = NOW() WHERE T199_Id = ?',
                    array($correcao, $usuario, $id)) === false) {
                    return self::FALHA;
                }
                return array($id, max(1, (int) $c['T199_Sequencial_Evento']));
            }
        }
        $sequencial = (int) ($cartas[0]['T199_Sequencial_Evento'] ?? 0) + 1;
        if ($sequencial > 20) {
            return self::LIMITE;
        }
        $id = $banco->executar("INSERT INTO T199 (T199_T007_Id, T199_C007_Id, T199_Data_Hora_Inclusao, T199_Sequencial_Evento, T199_Correcao, T199_Flag_Enviado)"
            . " VALUES (?, ?, NOW(), ?, ?, 'N')", array($nota, $usuario, $sequencial, $correcao));
        return $id === false ? self::FALHA : array((string) $id, $sequencial);
    }

    private static function guardar(string $pasta, string $arquivo, string $xml): void
    {
        if ($pasta === '') {
            return;
        }
        $caminho = rtrim($pasta, '/') . '/xml/' . $arquivo;
        if (!is_dir(dirname($caminho))) {
            @mkdir(dirname($caminho), 0775, true);
        }
        @file_put_contents($caminho, $xml);
    }

    /** @return array{ok: bool, mensagem: string} */
    private static function fim(bool $ok, string $mensagem): array
    {
        return array('ok' => $ok, 'mensagem' => $mensagem);
    }
}
