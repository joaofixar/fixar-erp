<?php

namespace Fx\Dominio\Fiscal\Nfe;

use Fx\Dominio\Comex\EstoqueDaDi;
use Fx\Dominio\Estoque\Historico;
use Fx\Framework\Banco\Conexao;

/**
 * A inutilização de uma faixa de números da NF-e: o ven003FormInutilizar (ven003/form.php:2015) e o
 * hardness/inutilizar_nfe (inutilizacao.php, enviar_inutilizacao.php, gravar_inutilizacao.php). O
 * pedido vai à Sefaz pela sped-nfe (PortaDaSefaz); com o protocolo, a faixa é gravada numa transação.
 *
 * A Sefaz responde 563 (com o protocolo no motivo) quando a faixa já foi inutilizada: é assim que a
 * faixa inutilizada na Sefaz, que não gravou na base, é recuperada; por isso a pendência na T127 do
 * legado fica de fora. Também ficam de fora a NFC-e (o PDV tem spec própria) e o modo treinamento.
 * Diferença de propósito: os efeitos valem para cada nota da faixa; o legado desfazia títulos e
 * estoque só da primeira (enviar_inutilizacao.php:245) e não atualizava o nome do status do pedido.
 */
final class Inutilizacao
{
    public const FALHA = 'Não foi possível ler a numeração.';
    public const FAIXA = 'Preencha a numeração inicial e a final, com a final maior ou igual à inicial.';
    public const JUSTIFICATIVA = 'A justificativa da inutilização deve ter de 15 a 255 caracteres.';
    public const SEM_CNPJ = 'Não foi preenchido o CNPJ no cadastro da empresa emitente.';
    public const ACIMA = 'Não foi possível inutilizar esta numeração, verifique se você inseriu a numeração corretamente.';

    private const HOMOLOGADA = '102';
    private const JA_INUTILIZADA = '563';

    /** Os campos zerados na nota inutilizada (enviar_inutilizacao.php:179-205). */
    private const ZERAR = array(
        'T007_Valor_Total', 'T007_Valor_Frete', 'T007_Valor_Total_Custo', 'T007_Valor_Total_Preco', 'T007_Valor_Total_Produtos',
        'T007_Valor_Total_Produtos_Sem_Desconto', 'T007_Valor_Total_Custo_Final', 'T007_Percentual_Comissao_Representante',
        'T007_Valor_Despesas_Acessorias', 'T007_Valor_Desconto', 'T007_Valor_Total_Base_ICMS_Impresso', 'T007_Valor_Total_Base_ICMS',
        'T007_Valor_Total_Base_ICMS_Sem_Reducao', 'T007_Valor_Total_Base_ICMS_Diferido', 'T007_Aliquota_ICMS', 'T007_Valor_Total_ICMS',
        'T007_Valor_Base_ICMS_Substituicao', 'T007_Valor_ICMS_Substituicao', 'T007_Valor_ICMS_Substituicao_Retencao',
        'T007_Valor_Total_Base_IPI', 'T007_Aliquota_IPI', 'T007_Valor_Total_IPI', 'T007_Valor_Total_PIS', 'T007_Valor_Total_COFINS',
    );

    /**
     * @param \Closure(array): PortaDaSefaz $porta recebe a empresa (Autorizacao::empresa) e devolve a porta
     * @return array{ok: bool, mensagem: string}
     */
    public static function inutilizar(Conexao $banco, int $empresa, int $serie, int $inicial, int $final, string $justificativa, \Closure $porta): array
    {
        if ($inicial <= 0 || $final < $inicial) {
            return self::fim(false, self::FAIXA);
        }
        $justificativa = Sefaz::semAcento($justificativa);
        if (strlen($justificativa) < 15 || strlen($justificativa) > 255) {
            return self::fim(false, self::JUSTIFICATIVA);
        }
        $linhas = $banco->consultar(
            'SELECT C004_Id, C004_Nome_Empresa, C004_Cnpj, C004_Certificado_Digital, C004_Senha_Certificados, C004_Versao_NFe,'
            . ' C004_Flag_Tipo_Preenchimento_Reforma_Tributaria, C004_Ambiente_NFe AS T007_Ambiente_NFe, D018_UF AS T007_Empresa_Usuaria_Uf, D018_Codigo_IBGE'
            . ' FROM C004 LEFT JOIN D020 ON D020_Id = C004_D020_Id LEFT JOIN D018 ON D018_Id = D020_D018_Id WHERE C004_Id = ?',
            array($empresa)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return self::fim(false, self::FALHA);
        }
        $c = $linhas[0];
        if (preg_replace('/\D/', '', (string) $c['C004_Cnpj']) === '') {
            return self::fim(false, self::SEM_CNPJ);
        }
        $recusa = self::recusa($banco, $empresa, $serie, $inicial, $final, (string) $c['T007_Ambiente_NFe'] === '1');
        if ($recusa !== null) {
            return self::fim(false, $recusa);
        }
        $dados = Autorizacao::empresa($c);
        if ($dados === null) {
            return self::fim(false, Autorizacao::SEM_CERTIFICADO);
        }
        try {
            $resposta = $porta($dados)->inutilizar($serie, $inicial, $final, $justificativa);
        } catch (\Throwable $e) {
            return self::fim(false, 'Sem resposta da Sefaz: ' . $e->getMessage());
        }
        $ret = self::ler($resposta);
        if ($ret['cStat'] === self::JA_INUTILIZADA && $ret['nProt'] === '' && preg_match('#\[nProt:([0-9]+)\]#', $ret['xMotivo'], $achado) === 1) {
            $ret['nProt'] = $achado[1];
        }
        if (!in_array($ret['cStat'], array(self::HOMOLOGADA, self::JA_INUTILIZADA), true) || $ret['nProt'] === '') {
            return self::fim(false, 'A Sefaz recusou a inutilização: ' . $ret['cStat'] . ' - ' . $ret['xMotivo']);
        }
        $quando = $ret['dhRecbto'] !== '' ? str_replace('T', ' ', substr($ret['dhRecbto'], 0, 19)) : date('Y-m-d H:i:s');
        $erro = self::gravar($banco, $c, $serie, $inicial, $final, $justificativa, $ret['nProt'], $quando);
        if ($erro !== null) {
            return self::fim(false, 'A numeração foi inutilizada na Sefaz (protocolo ' . $ret['nProt'] . '), mas a base não gravou: ' . $erro
                . ' Clique em Inutilizar de novo com a mesma faixa.');
        }
        $faixa = $inicial === $final ? 'Número ' . $inicial . ' inutilizado' : 'Números ' . $inicial . ' a ' . $final . ' inutilizados';
        return self::fim(true, $faixa . ' na série ' . $serie . ', protocolo ' . $ret['nProt'] . '.');
    }

    private static function recusa(Conexao $banco, int $empresa, int $serie, int $inicial, int $final, bool $producao): ?string
    {
        // A última nota da série: dos últimos 60 dias, senão de sempre (form.php:2122-2135).
        $ultima = null;
        foreach (array(' AND T007_Data_Emissao > DATE_ADD(CURDATE(), INTERVAL -60 DAY)', '') as $recorte) {
            $linhas = $banco->consultar(
                "SELECT T007_Numero_Nota_Fiscal AS Numero FROM T007 WHERE T007_C004_Id = ? AND T007_Flag_ACP = '6' AND T007_Serie = ?" . $recorte
                . ' ORDER BY ABS(T007_Numero_Nota_Fiscal) DESC LIMIT 1',
                array($empresa, $serie)
            );
            if ($linhas === false) {
                return self::FALHA;
            }
            if ($linhas !== array()) {
                $ultima = (int) $linhas[0]['Numero'];
                break;
            }
        }
        if ($ultima === null || $final > $ultima + 1) {
            return self::ACIMA;
        }
        // Em produção a faixa fica abaixo da última emitida (inutilizacao.php:111-116).
        if ($producao && $final >= $ultima) {
            return 'A última NF-e emitida é o número ' . $ultima . '; não utilize numeração igual ou superior.';
        }
        $notas = $banco->consultar(
            'SELECT T007_Numero_Nota_Fiscal, T007_Protocolo_Inutilizacao, T007_Numero_Protocolo_Cancelamento_Nfe, T007_Numero_Protocolo_Nfe'
            . " FROM T007 WHERE T007_C004_Id = ? AND T007_Flag_ACP = '6' AND T007_Serie = ? AND T007_Numero_Nota_Fiscal BETWEEN ? AND ?",
            array($empresa, $serie, $inicial, $final)
        );
        if ($notas === false) {
            return self::FALHA;
        }
        foreach ($notas as $n) {
            if (trim((string) $n['T007_Protocolo_Inutilizacao']) !== '') {
                return 'NF-e ' . $n['T007_Numero_Nota_Fiscal'] . ' já foi inutilizada.';
            }
            if (trim((string) $n['T007_Numero_Protocolo_Cancelamento_Nfe']) !== '') {
                return 'NF-e ' . $n['T007_Numero_Nota_Fiscal'] . ' está cancelada.';
            }
            if (trim((string) $n['T007_Numero_Protocolo_Nfe']) !== '') {
                return 'NF-e ' . $n['T007_Numero_Nota_Fiscal'] . ' já foi enviada para a Sefaz.';
            }
        }
        return null;
    }

    /** gravar_inutilizacao.php e o retorno do enviar_inutilizacao.php, numa transação. @return string|null o erro */
    private static function gravar(Conexao $banco, array $c, int $serie, int $inicial, int $final, string $justificativa, string $protocolo, string $quando): ?string
    {
        $empresa = (string) $c['C004_Id'];
        $faixa = " WHERE T007_C004_Id = ? AND T007_Flag_ACP = '6' AND T007_Serie = ? AND T007_Numero_Nota_Fiscal BETWEEN ? AND ?";
        $naFaixa = array($empresa, $serie, $inicial, $final);
        $existentes = $banco->consultar('SELECT T007_Id, T007_Numero_Nota_Fiscal, T007_T005_Id FROM T007' . $faixa, $naFaixa);
        if ($existentes === false) {
            return self::FALHA;
        }
        if (!$banco->iniciar()) {
            return self::FALHA;
        }
        $rodar = static function (string $sql, array $valores) use ($banco): bool {
            return $banco->executar($sql, $valores) !== false;
        };
        $ok = true;
        $tem = array_flip(array_map('intval', array_column($existentes, 'T007_Numero_Nota_Fiscal')));
        for ($numero = $inicial; $ok && $numero <= $final; $numero++) {
            if (!isset($tem[$numero])) {
                $ok = $rodar("INSERT INTO T007 (T007_Flag_ACP, T007_Data_Emissao, T007_Data_Saida, T007_C004_Id, T007_Numero_Nota_Fiscal, T007_Serie,"
                    . ' T007_Flag_Inutilizado, T007_Empresa_Usuaria_Cnpj, T007_Empresa_Usuaria_Codigo_Estado_IBGE, T007_Ambiente_NFe, T007_Flag_Contingencia)'
                    . " VALUES ('6', CURRENT_DATE(), CURRENT_DATE(), ?, ?, ?, 'S', ?, ?, ?, 'N')",
                    array($empresa, $numero, $serie, $c['C004_Cnpj'], $c['D018_Codigo_IBGE'], $c['T007_Ambiente_NFe']));
            }
        }
        $ok = $ok && $rodar("UPDATE T007 SET T007_Flag_Almoxarifado = 'N', T007_Flag_Inutilizado = 'S', T007_Versao_NFe = ?, T007_Protocolo_Inutilizacao = ?,"
            . ' T007_Data_Hora_Inutilizacao = ?, ' . implode(' = 0, ', self::ZERAR) . " = 0, T007_Flag_Calcular = 'N', T007_Justificativa_Inutilizacao = ?" . $faixa,
            array_merge(array($c['C004_Versao_NFe'], $protocolo, $quando), array($justificativa), $naFaixa));
        $produtos = array();
        foreach ($existentes as $n) {
            $nota = (string) $n['T007_Id'];
            $comandos = array(
                array('UPDATE T008 SET T008_Flag_Classificacao = 0 WHERE T008_T007_Id = ?', array($nota)),
                array("UPDATE T002 SET T002_Flag_Cancelada = 'S', T002_Data_Recebimento = CURRENT_DATE(), T002_Observacao_2 = '*** NF INUTILIZADA ***',"
                    . ' T002_Valor_Duplicata = 0, T002_Valor_Total = 0 WHERE T002_T007_Id = ?', array($nota)),
                array("UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_Data_Pagamento = CURRENT_DATE(), T015_Observacao_2 = '*** NF INUTILIZADA ***',"
                    . ' T015_Valor_Duplicata = 0, T015_Valor_Total = 0 WHERE T015_T007_Id = ?', array($nota)),
                EstoqueDaDi::limpar($nota),
                array("UPDATE T001 SET T001_Flag_Operacao = 'C' WHERE T001_T007_Id = ?", array($nota)),
            );
            if ((int) $n['T007_T005_Id'] > 0) {
                $comandos[] = array("UPDATE T005 SET T005_Flag_Status = '3', T005_Nome_Status = T005_Status_Pedido('3', 1), T005_Flag_Situacao = '1',"
                    . " T005_Flag_Almoxarifado = 'S' WHERE T005_Id = ?", array((int) $n['T007_T005_Id']));
            }
            foreach ($comandos as [$sql, $valores]) {
                $ok = $ok && $rodar($sql, $valores);
            }
            $itens = $ok ? $banco->consultar('SELECT DISTINCT T008_D009_Id FROM T008 WHERE T008_T007_Id = ? AND IFNULL(T008_D009_Id, 0) > 0', array($nota)) : array();
            if ($itens === false) {
                $ok = false;
            } else {
                $produtos = array_merge($produtos, array_column($itens, 'T008_D009_Id'));
            }
        }
        if (!$ok) {
            $erro = $banco->erro();
            $banco->desfazer();
            return $erro !== '' ? $erro : self::FALHA;
        }
        // O legado relê 50 linhas no modo venda (enviar_inutilizacao.php:271).
        foreach (array_unique($produtos) as $produto) {
            $erro = Historico::reprocessarVenda($banco, (string) $produto, 50);
            if ($erro !== null) {
                $banco->desfazer();
                return $erro;
            }
        }
        return $banco->confirmar() ? null : self::FALHA;
    }

    /** @return array{cStat: string, xMotivo: string, nProt: string, dhRecbto: string} do infInut */
    private static function ler(string $xml): array
    {
        $dom = new \DOMDocument();
        @$dom->loadXML($xml);
        $raiz = $dom->getElementsByTagName('infInut')->item(0) ?? $dom->documentElement;
        $valor = static function (string $tag) use ($raiz): string {
            $no = $raiz?->getElementsByTagName($tag)->item(0);
            return $no === null ? '' : trim($no->textContent);
        };
        return array('cStat' => $valor('cStat'), 'xMotivo' => $valor('xMotivo'), 'nProt' => $valor('nProt'), 'dhRecbto' => $valor('dhRecbto'));
    }

    /** @return array{ok: bool, mensagem: string} */
    private static function fim(bool $ok, string $mensagem): array
    {
        return array('ok' => $ok, 'mensagem' => $mensagem);
    }
}
