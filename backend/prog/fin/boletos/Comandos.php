<?php

namespace Fx\Prog\Fin\Boletos;

use Fx\Dominio\Financeiro\Cobranca\EmailDoBoleto;
use Fx\Dominio\Financeiro\Cobranca\GeracaoDaRemessa;
use Fx\Dominio\Financeiro\Cobranca\PdfDoBoleto;
use Fx\Framework\Contexto;

/**
 * Os comandos da tela de boletos: na lista, Gerar remessa, Baixar remessa anterior, Importar
 * retorno e Processar retorno de novo; nas linhas marcadas, Imprimir e Enviar por e-mail.
 */
final class Comandos
{
    /** menu.php: Financeiro > Contas a Receber [35]; o legado opera boleto e CNAB dentro do fin001. */
    public const PERMISSAO = 35;
    public const SEM_PERMISSAO = 'Seu perfil não tem a permissão do Contas a Receber.';

    public const REMESSA = 'gerarRemessa';
    public const REMESSA_ANTERIOR = 'remessaAnterior';
    public const RETORNO = 'importarRetorno';
    public const REPROCESSAR = 'processarRetorno';
    public const IMPRIMIR = 'imprimirBoletos';
    public const EMAIL = 'enviarBoletos';

    /** As contas ativas que cobram por boleto (bancos que o sistema gera), id => nome. */
    public static function contas(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT D007_Id, D007_Nome_Banco, D062_Numero_Banco FROM D007 LEFT JOIN D062 ON D062_Id = D007_D062_Id WHERE D007_C004_Id = ?"
            . " AND IFNULL(D007_Flag_Ativo, 'S') = 'S' AND D062_Numero_Banco IN ('001', '1', '033', '33', '341') AND D007_Flag_Tipo_Registro IN (1, 2) ORDER BY D007_Nome_Banco",
            array($contexto->empresa),
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $l) {
            $saida[(string) $l['D007_Id']] = trim((string) $l['D007_Nome_Banco']) . ' (' . str_pad((string) $l['D062_Numero_Banco'], 3, '0', STR_PAD_LEFT) . ')';
        }
        return $saida;
    }

    public static function daLista(Contexto $contexto): array
    {
        $contas = self::contas($contexto);
        return array(
            array(
                'nome' => self::REMESSA, 'rotulo' => 'Gerar remessa', 'onde' => 'lista', 'permissao' => self::PERMISSAO, 'arquivo' => true,
                'descricao' => 'Os boletos a enviar da conta vão num arquivo CNAB para o site do banco; eles passam para No banco.',
                'campos' => array(array('id' => 'conta', 'rotulo' => 'Conta', 'tipo' => 'escolha', 'valor' => (string) array_key_first($contas), 'obrigatorio' => true, 'opcoes' => $contas)),
            ),
            array(
                'nome' => self::RETORNO, 'rotulo' => 'Importar retorno', 'onde' => 'lista', 'permissao' => self::PERMISSAO,
                'descricao' => 'O arquivo de retorno baixado do banco. Os pagos que fecham com o saldo são baixados na conta do arquivo; o resto fica para conferir.',
                'campos' => array(array('id' => 'retorno', 'rotulo' => 'Arquivo de retorno', 'tipo' => 'arquivo')),
            ),
            array(
                'nome' => self::REMESSA_ANTERIOR, 'rotulo' => 'Baixar remessa anterior', 'onde' => 'lista', 'permissao' => self::PERMISSAO, 'arquivo' => true,
                'descricao' => 'O mesmo arquivo de uma remessa já gerada, para enviar de novo ao banco.',
                'campos' => array(array('id' => 'remessa', 'rotulo' => 'Remessa', 'tipo' => 'escolha', 'valor' => '', 'obrigatorio' => true, 'opcoes' => self::remessas($contexto))),
            ),
            array(
                'nome' => self::REPROCESSAR, 'rotulo' => 'Processar retorno de novo', 'onde' => 'lista', 'permissao' => self::PERMISSAO,
                'descricao' => 'Tenta de novo as linhas pendentes de um retorno (depois de corrigir o título ou a conta).',
                'campos' => array(array('id' => 'retornoId', 'rotulo' => 'Retorno', 'tipo' => 'escolha', 'valor' => '', 'obrigatorio' => true, 'opcoes' => self::retornosPendentes($contexto))),
            ),
        );
    }

    public static function daSelecao(): array
    {
        return array(
            array('nome' => self::IMPRIMIR, 'rotulo' => 'Imprimir', 'onde' => 'selecao', 'permissao' => self::PERMISSAO, 'arquivo' => true),
            array('nome' => self::EMAIL, 'rotulo' => 'Enviar por e-mail', 'onde' => 'selecao', 'permissao' => self::PERMISSAO,
                'descricao' => 'Cada boleto marcado vai em PDF para o e-mail de boleto do cliente (ou o geral).'),
        );
    }

    /** As últimas remessas da empresa, id => "161226 01 · ITAU · 12 títulos". */
    public static function remessas(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT T035_Id, T035_Nome_Arquivo, T035_Numero_Titulos, T035_Data_Processamento, D007_Nome_Banco FROM T035 LEFT JOIN D007 ON D007_Id = T035_D007_Id'
            . ' WHERE T035_C004_Id = ? ORDER BY T035_Id DESC LIMIT 30',
            array($contexto->empresa),
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $l) {
            $saida[(string) $l['T035_Id']] = trim((string) $l['T035_Nome_Arquivo']) . ' · ' . trim((string) $l['D007_Nome_Banco']) . ' · ' . (int) $l['T035_Numero_Titulos'] . ' título(s)';
        }
        return $saida;
    }

    /** Os retornos com linha pendente, id => "arquivo · data · N pendentes". */
    public static function retornosPendentes(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT T037_Id, T037_Nome_Arquivo, T037_Data_Processamento, SUM(T038_Flag_Autorizado = 'N') AS Pendentes FROM T037 JOIN T038 ON T038_T037_Id = T037_Id"
            . ' WHERE T037_C004_Id = ? AND T038_C007_Id_Processado IS NULL GROUP BY T037_Id HAVING Pendentes > 0 ORDER BY T037_Id DESC LIMIT 30',
            array($contexto->empresa),
        );
        $saida = array();
        foreach (is_array($linhas) ? $linhas : array() as $l) {
            $saida[(string) $l['T037_Id']] = trim((string) $l['T037_Nome_Arquivo']) . ' · ' . (string) $l['T037_Data_Processamento'] . ' · ' . (int) $l['Pendentes'] . ' pendente(s)';
        }
        return $saida;
    }

    /** O boleto da empresa, ou null. */
    public static function boleto(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $linhas = $contexto->banco->consultar('SELECT T117_Id, T117_Flag_Cancelado FROM T117 WHERE T117_Id = ? AND T117_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    public static function executar(string $nome, Contexto $contexto, array $dados): ?array
    {
        $nomes = array(self::REMESSA, self::REMESSA_ANTERIOR, self::RETORNO, self::REPROCESSAR, self::IMPRIMIR, self::EMAIL);
        if (!in_array($nome, $nomes, true)) {
            return null;
        }
        if (!$contexto->pode(self::PERMISSAO) || $contexto->banco === null) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        $db = $contexto->banco;
        $texto = static fn (string $chave): string => trim((string) ($dados[$chave] ?? ''));
        $marcados = array_values(array_filter(array_map('strval', (array) ($dados['chaves'] ?? array())), static fn (string $id): bool => self::boleto($contexto, $id) !== null));
        switch ($nome) {
            case self::REMESSA:
                $r = GeracaoDaRemessa::gerar($db, $contexto->empresa, $texto('conta'), new \DateTimeImmutable());
                if (!$r['ok']) {
                    return array('ok' => false, 'geral' => (string) $r['erro']);
                }
                return array(
                    'ok' => true,
                    'mensagem' => 'Remessa ' . $r['nome'] . ' com ' . $r['titulos'] . ' boleto(s), R$ ' . number_format((float) $r['total'], 2, ',', '.') . '. Envie o arquivo no site do banco.',
                    'arquivo' => array('nome' => $r['nome'] . '.REM', 'tipo' => 'text/plain', 'conteudo' => (string) $r['conteudo']),
                );
            case self::REMESSA_ANTERIOR:
                $linhas = $db->consultar('SELECT T035_Nome_Arquivo, T035_Conteudo_Arquivo FROM T035 WHERE T035_Id = ? AND T035_C004_Id = ?', array($texto('remessa'), $contexto->empresa));
                if (!is_array($linhas) || !isset($linhas[0]) || (string) $linhas[0]['T035_Conteudo_Arquivo'] === '') {
                    return array('ok' => false, 'geral' => 'Remessa não encontrada ou sem conteúdo.');
                }
                return array('ok' => true, 'arquivo' => array('nome' => trim((string) $linhas[0]['T035_Nome_Arquivo']) . '.REM', 'tipo' => 'text/plain', 'conteudo' => (string) $linhas[0]['T035_Conteudo_Arquivo']));
            case self::RETORNO:
                $arquivo = $dados['retorno'] ?? null;
                $origem = is_array($arquivo) ? (string) ($arquivo['origem'] ?? '') : '';
                $conteudo = $origem !== '' && is_file($origem) && filesize($origem) <= 10 * 1024 * 1024 ? file_get_contents($origem) : false;
                if ($conteudo === false) {
                    return array('ok' => false, 'erros' => array('retorno' => 'Envie o arquivo de retorno do banco (até 10 MB).'));
                }
                return self::comPendentes($contexto, Retorno::importar($contexto, basename((string) ($arquivo['nome'] ?? 'retorno')), $conteudo));
            case self::REPROCESSAR:
                $id = $texto('retornoId');
                $resumo = Retorno::processar($contexto, $id);
                return self::comPendentes($contexto, array('ok' => true, 'chave' => $id, 'mensagem' => Retorno::mensagem($resumo)));
            case self::IMPRIMIR:
                if ($marcados === array()) {
                    return array('ok' => false, 'geral' => 'Marque os boletos.');
                }
                $pdf = PdfDoBoleto::gerar($db, $contexto->empresa, $marcados);
                if (is_string($pdf)) {
                    return array('ok' => false, 'geral' => $pdf);
                }
                return array('ok' => true, 'chave' => $marcados[0], 'arquivo' => array('nome' => $pdf['nome'], 'tipo' => 'application/pdf', 'conteudo' => $pdf['pdf']));
            case self::EMAIL:
                if ($marcados === array()) {
                    return array('ok' => false, 'geral' => 'Marque os boletos.');
                }
                $enviados = 0;
                $falhas = array();
                foreach ($marcados as $id) {
                    $r = EmailDoBoleto::enviar($db, $contexto->empresa, $id, $contexto->configuracoes, $contexto->usuario);
                    if (is_array($r)) {
                        $enviados++;
                    } else {
                        $falhas[] = 'Boleto ' . $id . ': ' . $r;
                    }
                }
                if ($enviados === 0) {
                    return array('ok' => false, 'geral' => implode("\n", $falhas));
                }
                return array('ok' => true, 'chave' => $marcados[0], 'mensagem' => $enviados . ' boleto(s) enviado(s).' . ($falhas !== array() ? "\n" . implode("\n", $falhas) : ''));
        }
        return null;
    }

    /** Põe na mensagem do retorno as linhas que ficaram para conferir (até 10). */
    private static function comPendentes(Contexto $contexto, array $resposta): array
    {
        if (empty($resposta['ok']) || !isset($resposta['chave'])) {
            return $resposta;
        }
        $linhas = $contexto->banco?->consultar(
            "SELECT T038_Nosso_Numero, T038_Valor_Recebido, T038_Descricao_Situacao, T002_Numero_Duplicata FROM T038 LEFT JOIN T002 ON T002_Id = T038_T002_Id"
            . " WHERE T038_T037_Id = ? AND T038_Flag_Autorizado = 'N' ORDER BY T038_Id LIMIT 10",
            array((string) $resposta['chave']),
        );
        foreach (is_array($linhas) ? $linhas : array() as $l) {
            $resposta['mensagem'] .= "\n· " . (trim((string) $l['T002_Numero_Duplicata']) !== '' ? 'Título ' . trim((string) $l['T002_Numero_Duplicata']) : 'Nosso número ' . trim((string) $l['T038_Nosso_Numero']))
                . ', pago R$ ' . number_format((float) $l['T038_Valor_Recebido'], 2, ',', '.') . ': ' . trim((string) $l['T038_Descricao_Situacao']);
        }
        unset($resposta['resumo']);
        return $resposta;
    }
}
