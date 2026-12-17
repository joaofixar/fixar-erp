<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Cfop;

/** As leituras e o SQL dos itens da OC, que as Regras usam. */
final class Itens
{
    /** O item, se é de uma OC da empresa da sessão. */
    public static function daEmpresa(Contexto $contexto, string $id): ?array
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco->consultar('SELECT T225_Id, T225_T224_Id FROM T225 JOIN T224 ON T224_Id = T225_T224_Id'
            . ' WHERE T225_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    public static function ordemDoItem(Contexto $contexto, string $id): string
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T225_T224_Id FROM T225 WHERE T225_Id = ' . $id) : null;
        return is_array($linhas) ? (string) ($linhas[0]['T225_T224_Id'] ?? '') : '';
    }

    /** A totalização da OC e a renumeração dos itens (grid.php:321-327, na ordem do item). */
    public static function refazerOrdem(string $ordem): array
    {
        if (!ctype_digit($ordem)) {
            return array();
        }
        return array(
            "CALL T224_Gravar_Totalizacao_3('" . $ordem . "')",
            'SET @fx_item := 0',
            'UPDATE T225 SET T225_Item = (@fx_item := @fx_item + 1) WHERE T225_T224_Id = ' . $ordem . ' ORDER BY T225_Item, T225_Id',
        );
    }

    /**
     * CAD002::cad002RetornaPrecoCompra (src/hardness3/bibliotecas/classes/CAD002.php:3707-3766): o preço da
     * lista da OC, ou da do fornecedor; zero na D009 vale o da D041 sem empresa.
     */
    public static function precoDeCompra(Contexto $contexto, string $produto, string $lista, string $fornecedor): float
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($produto)) {
            return 0.0;
        }
        if ($lista === '' && ctype_digit($fornecedor)) {
            $d024 = $banco->consultar('SELECT D024_Flag_Lista_Preco FROM D024 WHERE D024_Id = ' . $fornecedor);
            $lista = is_array($d024) ? (string) ($d024[0]['D024_Flag_Lista_Preco'] ?? '') : '';
        }
        $linhas = $banco->consultar('SELECT D009_Preco_1, D009_Preco_2, D009_Preco_3, D041_Valor_Preco_Revenda, D041_Valor_Base, D041_Valor_Preco_Consumidor'
            . ' FROM D009 LEFT JOIN D049 ON D049_Id=D009_D049_Id LEFT JOIN D041 ON D041_D049_Id=D049_Id AND IFNULL(D041_C004_Id,0)=0 WHERE D009_Id = ' . $produto . ' LIMIT 1');
        $p = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        [$daLista, $daD041] = match ($lista) {
            '1' => array('D009_Preco_1', 'D041_Valor_Preco_Revenda'),
            '2' => array('D009_Preco_2', 'D041_Valor_Base'),
            '3' => array('D009_Preco_3', 'D041_Valor_Preco_Consumidor'),
            default => array('D009_Preco_1', 'D041_Valor_Preco_Consumidor'),
        };
        // O legado devolve number_format com 4 casas e a inclusão desfaz; aqui o arredondamento é o mesmo.
        return round((float) ($p[$daLista] ?? 0) > 0 ? (float) $p[$daLista] : (float) ($p[$daD041] ?? 0), 4);
    }

    /**
     * O que o JS da OC preenche ao escolher o produto (atualizarCamposProdutos, form_func-ajax.php:309-433):
     * o produto, a NCM ativa da classificação dele, o IPI, o preço de compra e o CFOP pela regra.
     */
    public static function doProduto(Contexto $contexto, string $produto, string $ordem): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($produto)) {
            return array();
        }
        $cab = ctype_digit($ordem) ? $banco->consultar('SELECT T224_D024_Id, T224_Flag_Destino_Produto, T224_C004_Id, T224_D006_Id, T224_Flag_ACP, T224_Flag_Lista_Preco'
            . ' FROM T224 WHERE T224_Id = ' . $ordem . ' AND T224_C004_Id = ' . $contexto->empresa) : null;
        $oc = is_array($cab) ? ($cab[0] ?? array()) : array();
        $fornecedor = (string) (int) ($oc['T224_D024_Id'] ?? 0);
        $linhas = $banco->consultar('SELECT D001_Codigo_Produto, D001_Descricao_Produto, D082_Marca, D001_D037_Id, D083_Codigo_Produto_Fornecedor,'
            . ' D049_Origem_Mercadoria, D009_Quantidade_Estoque_Liquido, D009_Quantidade_Estoque_Loja, D009_Quantidade_OC, D009_Quantidade_Estoque_Fora,'
            . " (SELECT D005_Id FROM D005 WHERE D005_Classificacao_Fiscal = D009_Classificacao_Fiscal(D009_Id) AND D005_Flag_Ativo = 'S' LIMIT 1) AS ncm,"
            . ' D009_IPI(' . (int) ($oc['T224_C004_Id'] ?? 0) . ', D009_Id, ' . $fornecedor . ', ' . (int) ($oc['T224_D006_Id'] ?? 0) . ", '1', '" . (int) ($oc['T224_Flag_ACP'] ?? 0) . "') AS ipi"
            . ' FROM D009 LEFT JOIN D049 ON D049_Id=D009_D049_Id LEFT JOIN D001 ON D001_Id=D049_D001_Id LEFT JOIN D082 ON D082_Id=D049_D082_Id'
            . ' LEFT JOIN D083 ON D083_D001_Id=D001_Id AND D083_D024_Id=' . $fornecedor
            . ' WHERE D009_Id = ' . $produto . ' AND D009_C004_Id = ' . $contexto->empresa);
        $p = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($p === null) {
            return array();
        }
        $numero = static fn (mixed $valor, int $casas = 2): string => number_format((float) $valor, $casas, ',', '.');
        $preco = self::precoDeCompra($contexto, $produto, (string) ($oc['T224_Flag_Lista_Preco'] ?? ''), $fornecedor);
        return array('valores' => array(
            'T225_Codigo_Produto' => (string) ($p['D001_Codigo_Produto'] ?? ''),
            'T225_Descricao_Produto' => (string) ($p['D001_Descricao_Produto'] ?? ''),
            'fx_Marca' => (string) ($p['D082_Marca'] ?? ''),
            'T225_D037_Id' => (string) ($p['D001_D037_Id'] ?? ''),
            'T225_D005_Id' => (string) ($p['ncm'] ?? ''),
            'T225_Codigo_Substituto' => (string) ($p['D083_Codigo_Produto_Fornecedor'] ?? ''),
            'T225_Flag_Origem_Produto' => (string) ($p['D049_Origem_Mercadoria'] ?? ''),
            'T225_Flag_Destino_Produto' => (string) ($oc['T224_Flag_Destino_Produto'] ?? ''),
            'T225_Aliquota_IPI' => $numero($p['ipi'] ?? 0),
            'T225_Valor_Preco_Unitario' => $numero($preco, 4),
            // form_func-ajax.php:424: o CFOP pela regra, só com fornecedor e produto.
            'T225_D006_Id' => Cfop::doItem($contexto, $fornecedor, $produto, '', ''),
            'fx_estoqueLiquido' => $numero($p['D009_Quantidade_Estoque_Liquido'] ?? 0),
            'fx_estoqueLoja' => $numero($p['D009_Quantidade_Estoque_Loja'] ?? 0),
            'fx_estoqueTotal' => $numero((float) ($p['D009_Quantidade_Estoque_Liquido'] ?? 0) + (float) ($p['D009_Quantidade_Estoque_Loja'] ?? 0)),
            'fx_ordemCompra' => $numero($p['D009_Quantidade_OC'] ?? 0),
            'fx_estoqueFora' => $numero($p['D009_Quantidade_Estoque_Fora'] ?? 0),
        ));
    }

    /**
     * CAD002::definirCodigoFornecedor com Cliente = true (CAD002.php:5288-5376), como na cotação: a D083
     * do produto e do fornecedor recebe o código digitado; sem linha, nasce só com código.
     */
    public static function codigoNoFornecedor(string $id): array
    {
        $doItem = ' FROM T225 JOIN T224 ON T224_Id = T225_T224_Id JOIN D009 ON D009_Id = T225_D009_Id JOIN D049 ON D049_Id = D009_D049_Id WHERE T225_Id = ' . $id;
        return array(
            "UPDATE D083 JOIN (SELECT T224_D024_Id, D049_D001_Id, T225_Codigo_Substituto" . $doItem . ") AS Item"
            . ' ON D083_D001_Id = Item.D049_D001_Id AND D083_D024_Id = Item.T224_D024_Id'
            . " SET D083_Codigo_Produto_Fornecedor = IF(IFNULL(Item.T225_Codigo_Substituto, '') != '', Item.T225_Codigo_Substituto, D083_Codigo_Produto_Fornecedor), D083_Flag_Cliente = 'S'",
            'INSERT INTO D083 (D083_D049_Id, D083_D001_Id, D083_D024_Id, D083_Data_Cadastro, D083_Flag_Cliente, D083_Flag_Fornecedor, D083_Codigo_Produto_Fornecedor, D083_Codigo_Barras)'
            . " SELECT D049_Id, D049_D001_Id, T224_D024_Id, CURDATE(), 'S', 'N', T225_Codigo_Substituto, ''" . $doItem
            . " AND IFNULL(T225_Codigo_Substituto, '') != '' AND NOT EXISTS (SELECT 1 FROM D083 WHERE D083_D001_Id = D049_D001_Id AND D083_D024_Id = T224_D024_Id)",
        );
    }
}
