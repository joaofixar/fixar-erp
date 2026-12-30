<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O cabeçalho da OC: a gravação do est016form01 e do est016FormIncluirOC (src/hardness3/prog/est/est016/form.php)
 * e os gatilhos e a trava da configuracoes/T224.php.
 *
 * Diferença: alterar o cabeçalho não zera os preços brutos dos itens (T224.php:42). Com a C031
 * precopadraoVendaProduto bruto, é deles que saem o PDF e os descontos, e a OC ficaria com preço zero.
 */
final class Regras extends Base
{
    /** As listas da OC na visão do fornecedor só leem. */
    public const RECUSA = 'Aqui a ordem de compra só se consulta: inclua e edite pela aba Ordem Compra do S.R.M.';
    public const APROVADA = 'Ordem de Compra já está aprovada!';
    public const COM_PEDIDO = 'Já foi gerado um Pedido para esta Ordem de Transferência.';
    /** As observações se mudam mesmo na OC travada (T224.php:112-114); a do pagamento tinha botão próprio (EST016::gravarObservacao). */
    private const OBSERVACOES = array('T224_Observacao', 'T224_Observacao_Comercial', 'T224_Observacao_Nota_Fiscal', 'T224_Observacao_1', 'T224_Observacao_Pagamento');

    /** Só a OC da empresa da sessão, como a lista (Grade.php). */
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T224_Id FROM T224 WHERE T224_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) && $linhas !== array();
    }

    /** restricaoTravar (configuracoes/T224.php:68-115): recusa só se mudou algo além das observações. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $id = (string) $pedido->acaoId;
        if ($id === '' || !ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $motivo = self::trava($contexto, $id);
        if ($motivo === null) {
            return null;
        }
        $pares = array_diff_key(Gravacao::pares((new Formulario())->definicao($contexto), $pedido->campos, 'T224'), array_flip(self::OBSERVACOES));
        if ($pares === array()) {
            return null;
        }
        $iguais = array();
        foreach ($pares as $coluna => $valor) {
            $iguais[] = 'COALESCE(' . $coluna . ", '') = COALESCE(" . $valor . ", '')";
        }
        $mudou = $contexto->banco->consultar('SELECT T224_Id FROM T224 WHERE T224_Id = ' . $id . ' AND NOT (' . implode(' AND ', $iguais) . ')');
        return is_array($mudou) && $mudou !== array() ? $motivo : null;
    }

    /**
     * T224.php:72-110: aprovada (status fora de 0, vazio e 2) sem a alçada 4 nem a C029 199; ligada a
     * NF-e travada; ou com pedido (T005) não cancelado.
     */
    public static function trava(Contexto $contexto, string $id): ?string
    {
        $linhas = $contexto->banco?->consultar("SELECT T224_Flag_Status,"
            . " (SELECT T013_Numero_Nota_Fiscal FROM T013 JOIN T014 ON T014_T013_Id = T013_Id JOIN T225 ON T225_Id = T014_T225_Id"
            . " WHERE T225_T224_Id = T224_Id AND T013_Flag_Travar_Nota = 'S' LIMIT 1) AS nota,"
            . " (SELECT COUNT(*) FROM T005 WHERE T005_T224_Id = T224_Id AND T005_Flag_Status != '8') AS pedidos"
            . ' FROM T224 WHERE T224_Id = ' . $id);
        $l = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($l === null) {
            return null;
        }
        // A ordem do legado: a última que se aplica é a mensagem.
        if ((int) ($l['pedidos'] ?? 0) > 0) {
            return self::COM_PEDIDO;
        }
        if ((string) ($l['nota'] ?? '') !== '') {
            return 'Não é possível alterar OC vinculada a NF-e ' . $l['nota'] . ' já finalizada.';
        }
        $status = (string) ($l['T224_Flag_Status'] ?? '');
        if (!in_array($status, array('0', '', '2'), true) && $contexto->alcada !== 4 && !$contexto->pode(199)) {
            return self::APROVADA;
        }
        return null;
    }

    /**
     * form.php:5465-5503: a empresa e a condição de pagamento do fornecedor, só a que ele tem preenchida;
     * insertAfter (T224.php:25-28): a totalização e os prazos.
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $doFornecedor = '';
        foreach (array(
            'T224_Pgto_Primeiro_Vcto_Tipo' => 'D024_Pgto_Primeiro_Vcto_Tipo',
            'T224_Pgto_Primeiro_Vcto_Valor' => 'D024_Prazo_Parcela',
            'T224_Pgto_Dias_Vcto_Tipo' => 'D024_Pgto_Dias_Vcto_Tipo',
            'T224_Pgto_Dias_Vcto_Valor' => 'D024_Dias_Vencimento',
            'T224_Pgto_Portador' => 'D024A_D031_Id',
            'T224_Pgto_Parcelas' => 'D024_Quantidade_Parcelas',
        ) as $coluna => $origem) {
            $doFornecedor .= ' ' . $coluna . " = IF(COALESCE(" . $origem . ", '') NOT IN ('', '0'), " . $origem . ', ' . $coluna . '),';
        }
        return array(
            'UPDATE T224 LEFT JOIN D024 ON D024_Id = T224_D024_Id LEFT JOIN D024A ON D024A_D024_Id = D024_Id SET' . $doFornecedor
            . ' T224_C004_Id = ' . $contexto->empresa . ' WHERE T224_Id = ' . $id,
            "CALL T224_Gravar_Totalizacao_3('" . $id . "')",
            'UPDATE T224 SET T224_Prazos_Pagamentos = T224_Prazos(T224_Id) WHERE T224_Id = ' . $id,
        );
    }

    /**
     * form.php:271-274: o nome da transportadora; updateAfter (T224.php:38-49): a totalização de cada
     * item, os prazos pelas parcelas, quando há, a finalizada com valor pendente de volta ao status 9 e
     * a totalização da OC.
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        $sql = array("UPDATE T224 LEFT JOIN D022 ON D022_Id = T224_D022_Id SET T224_Nome_Transportadora = COALESCE(D022_Nome_Empresa, '') WHERE T224_Id = " . $id);
        $itens = $contexto->banco?->consultar('SELECT T225_Id FROM T225 WHERE T225_T224_Id = ' . $id);
        foreach (is_array($itens) ? array_column($itens, 'T225_Id') : array() as $item) {
            $sql[] = "CALL T225_Gravar_Totalizacao('" . (int) $item . "')";
        }
        $sql[] = "UPDATE T224 SET T224_Prazos_Pagamentos = IF(T224_Prazos(T224_Id) = '', T224_Prazos_Pagamentos, T224_Prazos(T224_Id)) WHERE T224_Id = " . $id;
        $sql[] = "UPDATE T224 SET T224_Flag_Status = '9', T224_Nome_Status = T224_Status_Pedido('9', T224_Id) WHERE T224_Id = " . $id
            . " AND T224_Flag_Status = '10' AND T224_Valor_Pendente > 0";
        $sql[] = "CALL T224_Gravar_Totalizacao_3('" . $id . "')";
        return $sql;
    }
}
