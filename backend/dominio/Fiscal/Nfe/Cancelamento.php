<?php

namespace Fx\Dominio\Fiscal\Nfe;

use Fx\Dominio\Estoque\Historico;
use Fx\Framework\Banco\Conexao;
use NFePHP\NFe\Complements;

/**
 * O cancelamento da nota emitida: VEN003::verificaCancelarNF (VEN003.php:16901), cancelarNotaFiscal
 * (:17002) e gravarCancelamento (:17247). Na NF-e o evento vai à Sefaz pela sped-nfe (PortaDaSefaz);
 * o cupom e o ACP (T007_Flag_ACP 4 e 3) só desfazem os efeitos.
 *
 * O protocolo do cancelamento é gravado assim que a Sefaz responde, fora da transação dos efeitos:
 * se os efeitos falharem, a nota já cancelada na Sefaz é cancelada de novo só na base.
 *
 * Diferenças de propósito: a NFC-e fica com o PDV (spec própria); sem contingência (SVC), sem o modo
 * treinamento e sem a integração WMS Cyberlog, que a Fixar não usa. O D024 não refaz a primeira e a
 * última compra: a função que o legado chama para isso não existe na base (infra/banco/fotografia.sql),
 * e o UPDATE do legado falha calado. O estoque relê as últimas 20 linhas no modo venda (Historico);
 * o custo e as estatísticas ficam com o processo automático (D009A_Flag_Atualizar_Estoque).
 */
final class Cancelamento
{
    public const FALHA = 'Não foi possível ler a nota.';
    public const JA_CANCELADA = 'Essa nota fiscal já foi cancelada.';
    public const SEM_MOTIVO = 'Preencha o motivo do cancelamento.';
    public const MOTIVO_CURTO = 'O motivo do cancelamento deve ter de 15 a 255 caracteres.';
    public const SEM_PROTOCOLO = 'Esta NF-e ainda não tem protocolo de autorização e não pode ser cancelada.';
    public const SEM_CHAVE = 'Esta NF-e não tem chave de acesso e não pode ser cancelada.';
    public const NFCE = 'A NFC-e é cancelada pelo PDV.';

    /** Evento registrado (135, 155) e duplicidade de evento (573). */
    private const REGISTRADO = array('135', '155');
    private const DUPLICIDADE = '573';

    /**
     * @param \Closure(array): PortaDaSefaz $porta recebe a empresa (Autorizacao::empresa) e devolve a porta
     * @param string $pasta a pasta nfe da empresa (dados_usuarios/{base}/nfe); vazia = só no banco
     * @return array{ok: bool, mensagem: string}
     */
    public static function cancelar(Conexao $banco, string $nota, string $motivo, \Closure $porta, string $pasta): array
    {
        $linhas = $banco->consultar(
            'SELECT T007_Id, T007_C004_Id, T007_T005_Id, T007_Flag_ACP, T007_Flag_Cancelada, T007_Numero_Nota_Fiscal, T007_Numero_Protocolo_Nfe,'
            . ' T007_Chave_Acesso_Nfe, T007_Numero_Protocolo_Cancelamento_Nfe, T007_Ambiente_NFe, T007_Empresa_Usuaria_Uf,'
            . ' C004_Nome_Empresa, C004_Cnpj, C004_Certificado_Digital, C004_Senha_Certificados, C004_Flag_Tipo_Preenchimento_Reforma_Tributaria'
            . ' FROM T007 LEFT JOIN C004 ON C004_Id = T007_C004_Id WHERE T007_Id = ?',
            array($nota)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return self::fim(false, self::FALHA);
        }
        $n = $linhas[0];
        $recusa = self::recusa($banco, $nota, $n);
        if ($recusa !== null) {
            return self::fim(false, $recusa);
        }
        $motivo = self::motivo($motivo);
        if ($motivo === '') {
            return self::fim(false, self::SEM_MOTIVO);
        }
        $eletronica = (string) $n['T007_Flag_ACP'] === '6';
        $protocolo = '';
        if ($eletronica) {
            $protocolo = trim((string) $n['T007_Numero_Protocolo_Cancelamento_Nfe']);
            if ($protocolo === '') {
                $sefaz = self::sefaz($banco, $nota, $n, $motivo, $porta, $pasta);
                if (!$sefaz['ok']) {
                    return $sefaz;
                }
                $protocolo = $sefaz['mensagem'];
            }
        }
        $erro = self::efeitos($banco, $nota, $n, $motivo);
        if ($erro !== null) {
            return self::fim(false, $eletronica
                ? 'A NF-e foi cancelada na Sefaz (protocolo ' . $protocolo . '), mas a base não gravou o cancelamento: ' . $erro . ' Clique em Cancelar de novo.'
                : 'A base não gravou o cancelamento: ' . $erro);
        }
        return self::fim(true, 'Nota ' . $n['T007_Numero_Nota_Fiscal'] . ' cancelada' . ($eletronica ? ', protocolo ' . $protocolo : '') . '.');
    }

    /** As recusas do verificaCancelarNF (VEN003.php:16908-16972) e as da NF-e (:17080-17095). */
    private static function recusa(Conexao $banco, string $nota, array $n): ?string
    {
        if ((string) $n['T007_Flag_Cancelada'] === 'S') {
            return self::JA_CANCELADA;
        }
        if ((string) $n['T007_Flag_ACP'] === '8') {
            return self::NFCE;
        }
        if ((string) $n['T007_Flag_ACP'] === '6') {
            if (trim((string) $n['T007_Numero_Protocolo_Nfe']) === '') {
                return self::SEM_PROTOCOLO;
            }
            if (trim((string) $n['T007_Chave_Acesso_Nfe']) === '') {
                return self::SEM_CHAVE;
            }
        }
        $consultas = array(
            'Existem títulos a receber baixados.' => "SELECT T002_Id FROM T002 WHERE T002_T007_Id = ? AND T002_Data_Recebimento != '0000-00-00'"
                . ' AND (T002_Valor_Duplicata > 0 OR T002_Valor_Total > 0) LIMIT 1',
            'Existem títulos que já foram enviados para o banco.' => 'SELECT T002_Id FROM T002 WHERE T002_T007_Id = ? AND T002_T035_Id > 0 LIMIT 1',
            'Existem títulos a pagar baixados.' => "SELECT T015_Id FROM T015 WHERE T015_T007_Id = ? AND T015_Data_Pagamento != '0000-00-00' LIMIT 1",
            'Existem pedidos relacionados a esta nota.' => 'SELECT T006_Id FROM T006 JOIN T008 ON T008_Id = T006_T008_Id LEFT JOIN T005 ON T005_Id = T006_T005_Id'
                . " WHERE T008_T007_Id = ? AND T005_Flag_Status NOT IN ('8', '5', '4') LIMIT 1",
        );
        foreach ($consultas as $motivo => $sql) {
            $achou = $banco->consultar($sql, array($nota));
            if ($achou === false) {
                return self::FALHA;
            }
            if ($achou !== array()) {
                return $motivo;
            }
        }
        $emitidas = $banco->consultar(
            'SELECT DISTINCT Ligada.T007_Numero_Nota_Fiscal AS Numero FROM T008 AS Item JOIN T008 AS Filho ON Filho.T008_T008_Id = Item.T008_Id'
            . " JOIN T007 AS Ligada ON Ligada.T007_Id = Filho.T008_T007_Id WHERE Item.T008_T007_Id = ? AND Ligada.T007_Flag_Cancelada != 'S'"
            . " AND Ligada.T007_Flag_Finalidade_NFe != '1'",
            array($nota)
        );
        if ($emitidas === false) {
            return self::FALHA;
        }
        if ($emitidas !== array()) {
            return 'Existem notas emitidas relacionadas a esta nota: ' . implode(', ', array_column($emitidas, 'Numero')) . '.';
        }
        $recebidas = $banco->consultar(
            'SELECT DISTINCT T013_Numero_Nota_Fiscal AS Numero FROM T008 JOIN T014 ON T014_T008_Id = T008_Id LEFT JOIN T013 ON T013_Id = T014_T013_Id'
            . " WHERE T008_T007_Id = ? AND T013_Flag_Cancelada != 'S'",
            array($nota)
        );
        if ($recebidas === false) {
            return self::FALHA;
        }
        if ($recebidas !== array()) {
            return 'Já existe NF recebida vinculada a esta devolução que não está cancelada. Verifique se a NF recebida deve ser cancelada antes.'
                . ' Notas recebidas: ' . implode(', ', array_column($recebidas, 'Numero')) . '.';
        }
        return null;
    }

    /** O motivo numa linha e sem acento, como o legado (VEN003.php:17018-17026); a NF-e pede de 15 a 255. */
    private static function motivo(string $motivo): string
    {
        $linha = trim(str_replace(array("\r", "\n"), array('', ' '), $motivo));
        return $linha === '' ? '' : trim((string) @iconv('UTF-8', 'ASCII//TRANSLIT', $linha));
    }

    /** O evento na Sefaz. ok com o protocolo na mensagem; o protocolo já fica gravado na nota. */
    private static function sefaz(Conexao $banco, string $nota, array $n, string $motivo, \Closure $porta, string $pasta): array
    {
        if (strlen($motivo) < 15 || strlen($motivo) > 255) {
            return self::fim(false, self::MOTIVO_CURTO);
        }
        $empresa = Autorizacao::empresa($n);
        if ($empresa === null) {
            return self::fim(false, Autorizacao::SEM_CERTIFICADO);
        }
        try {
            $evento = $porta($empresa)->cancelar((string) $n['T007_Chave_Acesso_Nfe'], (string) $n['T007_Numero_Protocolo_Nfe'], $motivo);
        } catch (\Throwable $e) {
            return self::fim(false, 'Sem resposta da Sefaz: ' . $e->getMessage());
        }
        $ret = self::ler($evento['resposta']);
        if ($ret['cStat'] === self::DUPLICIDADE) {
            return self::fim(false, 'A Sefaz já tem o cancelamento desta NF-e, mas a nota não tem o protocolo. Avise o suporte. (' . $ret['xMotivo'] . ')');
        }
        if (!in_array($ret['cStat'], self::REGISTRADO, true) || $ret['nProt'] === '') {
            return self::fim(false, 'A Sefaz recusou o cancelamento: ' . $ret['cStat'] . ' - ' . $ret['xMotivo']);
        }
        $quando = str_replace('T', ' ', substr($ret['dhRegEvento'], 0, 19));
        if ($banco->executar('UPDATE T007 SET T007_Numero_Protocolo_Cancelamento_Nfe = ?, T007_Data_Hora_Cancelamento_Nfe = ? WHERE T007_Id = ?',
            array($ret['nProt'], $quando, $nota)) === false) {
            return self::fim(false, 'A NF-e foi cancelada na Sefaz (protocolo ' . $ret['nProt'] . '), mas a base não gravou o protocolo. Avise o suporte.');
        }
        try {
            $proc = Complements::toAuthorize($evento['pedido'], $evento['resposta']);
        } catch (\Throwable) {
            $proc = $evento['resposta'];
        }
        // Onde o abreXMLCancelamento do legado lê (ven003/grid_func-ajax.php:205-206).
        self::guardar($pasta, 'autorizado/ID' . $ret['nProt'] . '.xml', $proc);
        return self::fim(true, $ret['nProt']);
    }

    /** O gravarCancelamento (VEN003.php:17247-17410), numa transação. @return string|null o erro */
    private static function efeitos(Conexao $banco, string $nota, array $n, string $motivo): ?string
    {
        $produtos = $banco->consultar(
            "SELECT DISTINCT T008_D009_Id FROM T008 WHERE T008_T007_Id = ? AND IFNULL(T008_D009_Id, 0) > 0",
            array($nota)
        );
        if ($produtos === false) {
            return self::FALHA;
        }
        $zerar = array(
            'T007_Valor_Total', 'T007_Valor_Frete', 'T007_Valor_Total_Custo', 'T007_Valor_Total_Preco', 'T007_Valor_Total_Produtos',
            'T007_Valor_Total_Produtos_Sem_Desconto', 'T007_Valor_Total_Custo_Final', 'T007_Percentual_Comissao_Representante',
            'T007_Valor_Comissao_Representante', 'T007_Percentual_Comissao', 'T007_Valor_Total_Comissao', 'T007_Percentual_Comissao_Externo',
            'T007_Valor_Total_Comissao_Externo', 'T007_Percentual_Comissao_Usuario', 'T007_Valor_Total_Comissao_Usuario',
            'T007_Valor_Despesas_Acessorias', 'T007_Valor_Desconto', 'T007_Valor_Total_Base_ICMS_Impresso', 'T007_Valor_Total_Base_ICMS',
            'T007_Valor_Total_Base_ICMS_Sem_Reducao', 'T007_Valor_Total_Base_ICMS_Diferido', 'T007_Aliquota_ICMS', 'T007_Valor_Total_ICMS',
            'T007_Valor_Base_ICMS_Substituicao', 'T007_Valor_ICMS_Substituicao', 'T007_Valor_ICMS_Substituicao_Retencao',
            'T007_Valor_Total_Base_IPI', 'T007_Aliquota_IPI', 'T007_Valor_Total_IPI', 'T007_Valor_Total_PIS', 'T007_Valor_Total_COFINS',
        );
        $comandos = array(
            array("UPDATE T007 SET T007_T005_Id = '', T007_Flag_Cancelada = 'S', T007_Flag_Classificacao = 0, T007_Observacao_Cancelamento = ?, "
                . implode(' = 0, ', $zerar) . ' = 0 WHERE T007_Id = ?', array($motivo, $nota)),
            array('UPDATE T008 SET T008_Flag_Classificacao = 0 WHERE T008_T007_Id = ?', array($nota)),
            array("UPDATE T117 JOIN T002 ON T002_T117_Id = T117_Id SET T117_Flag_Cancelado = 'S' WHERE T002_T007_Id = ?", array($nota)),
            array("UPDATE T002 SET T002_Flag_Cancelada = 'S', T002_Data_Recebimento = CURRENT_DATE(), T002_Observacao_2 = '*** NF CANCELADA ***',"
                . ' T002_Valor_Duplicata = 0, T002_Valor_Total = 0, T002_Valor_Comissao = 0, T002_Percentual_Comissao = 0,'
                . ' T002_Valor_Comissao_Representante = 0, T002_Percentual_Comissao_Representante = 0, T002_Valor_Total_Comissao_Externo = 0,'
                . ' T002_Percentual_Comissao_Externo = 0, T002_Valor_Total_Comissao_Usuario = 0, T002_Percentual_Comissao_Usuario = 0'
                . ' WHERE T002_T007_Id = ?', array($nota)),
            array("UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_Data_Pagamento = CURRENT_DATE(), T015_Observacao_2 = '*** NF CANCELADA ***',"
                . ' T015_Valor_Duplicata = 0, T015_Valor_Total = 0 WHERE T015_T007_Id = ?', array($nota)),
            array("UPDATE T001 SET T001_Flag_Operacao = 'C' WHERE T001_T007_Id = ?", array($nota)),
            array("UPDATE T072 SET T072_Flag_Atualizado = 'S' WHERE T072_T007_Id = ?", array($nota)),
        );
        // Com outra nota no mesmo pedido, o pedido segue coletado (VEN003.php:17394-17403; a contagem é depois de soltar esta).
        $pedido = (int) $n['T007_T005_Id'];
        if ($pedido > 0) {
            $comandos[] = array("UPDATE T005 SET T005_Flag_Status = '3', T005_Nome_Status = T005_Status_Pedido('3', 1), T005_Flag_Situacao = '1',"
                . " T005_Flag_Almoxarifado = 'S' WHERE T005_Id = ? AND (SELECT COUNT(*) FROM T007 WHERE T007_T005_Id = ?) < 2", array($pedido, $pedido));
        }
        if (!$banco->iniciar()) {
            return self::FALHA;
        }
        foreach ($comandos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $erro = $banco->erro();
                $banco->desfazer();
                return $erro !== '' ? $erro : 'falhou ' . strtok($sql, ' ') . '.';
            }
        }
        foreach ($produtos as $p) {
            $erro = Historico::reprocessarVenda($banco, (string) $p['T008_D009_Id'], 20);
            if ($erro !== null) {
                $banco->desfazer();
                return $erro;
            }
        }
        return $banco->confirmar() ? null : self::FALHA;
    }

    /** @return array{cStat: string, xMotivo: string, nProt: string, dhRegEvento: string} do infEvento, ou do lote */
    private static function ler(string $xml): array
    {
        $dom = new \DOMDocument();
        @$dom->loadXML($xml);
        $evento = $dom->getElementsByTagName('infEvento')->item(0);
        $raiz = $evento ?? $dom->documentElement;
        $valor = static function (string $tag) use ($raiz): string {
            $no = $raiz?->getElementsByTagName($tag)->item(0);
            return $no === null ? '' : trim($no->textContent);
        };
        return array('cStat' => $valor('cStat'), 'xMotivo' => $valor('xMotivo'), 'nProt' => $valor('nProt'), 'dhRegEvento' => $valor('dhRegEvento'));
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
