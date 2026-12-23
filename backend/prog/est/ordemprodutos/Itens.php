<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Est\Cotacaoprodutos\Cfop;

/** As leituras e o SQL dos itens da OC, que as Regras usam. */
final class Itens
{
    public const NAO_ACHADO = 'Item não encontrado.';
    public const FALHA = 'Não foi possível gravar na base local.';
    /** atualizarAliquotasPedidos (EST016.php:1384). */
    public const DEVOLUCAO = 'Este é um pedido para emissão de nota de devolução, não é possivel executar a atualização de aliquotas';
    public const SEM_CFOP = 'Não foi possível achar o CFOP de compra do produto %s.';

    /**
     * O saldo de cada linha como CASE. Os gatilhos da T225 gravam na D009, e o MariaDB recusa (1442) o comando
     * que a leia enquanto grava a T225: o saldo é lido antes.
     *
     * @param list<array<string, mixed>> $linhas com a chave e o D009_Quantidade_Estoque_Liquido
     */
    public static function saldo(string $chave, array $linhas): string
    {
        $quando = '';
        foreach ($linhas as $linha) {
            if (is_numeric($linha['D009_Quantidade_Estoque_Liquido'] ?? null)) {
                $quando .= ' WHEN ' . (int) $linha[$chave] . ' THEN ' . $linha['D009_Quantidade_Estoque_Liquido'];
            }
        }
        return $quando === '' ? 'NULL' : 'CASE ' . $chave . $quando . ' END';
    }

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
     * O CFOP pela regra e as alíquotas dos itens marcados: est016atualizarCFOP (EST016.php:4889-4911) e o laço do
     * atualizarAliquota (form_func-ajax.php:505-647, EST016.php:1358), que recusa a OC de devolução. Vale a trava
     * da T225. Um item com erro recusa todos, como na cotação.
     * Diferenças: sem CFOP achado, recusa (o legado apaga o do item, que a T225 exige). Ficam de fora a escolha
     * dos impostos, a tabela do fornecedor, os demonstrativos e o custo de venda (ticket 35).
     */
    public static function recalcular(Contexto $contexto, mixed $chaves): array
    {
        $banco = $contexto->banco;
        $recusa = static fn (string $motivo): array => array('ok' => false, 'geral' => $motivo);
        $ids = is_array($chaves) ? array_values(array_unique(array_filter($chaves, static fn ($id): bool => is_string($id) && ctype_digit($id)))) : array();
        if ($banco === null || $ids === array() || count($ids) !== count($chaves)) {
            return $recusa(self::NAO_ACHADO);
        }
        $marcas = implode(', ', array_fill(0, count($ids), '?'));
        $itens = $banco->consultar('SELECT T225_Id, T225_T224_Id, T225_D009_Id, T225_Codigo_Produto, T225_Flag_Origem_Produto, T225_Flag_Destino_Produto, T224_D024_Id, T224_Flag_Devolucao,'
            . ' D001_Flag_Pre_Cadastro, D001_D037_Id FROM T225 JOIN T224 ON T224_Id = T225_T224_Id LEFT JOIN D009 ON D009_Id = T225_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE T225_Id IN (' . $marcas . ') AND T224_C004_Id = ?', array(...$ids, $contexto->empresa));
        if (!is_array($itens)) {
            return $recusa(self::FALHA);
        }
        if (count($itens) !== count($ids)) {
            return $recusa(self::NAO_ACHADO);
        }
        $regras = new Regras();
        $passos = array();
        $erros = array();
        foreach ($itens as $item) {
            $id = (string) $item['T225_Id'];
            $trava = ($item['T224_Flag_Devolucao'] ?? '') === 'S' ? self::DEVOLUCAO : $regras->recusaExcluir($contexto, $id);
            if ($trava !== null) {
                return $recusa($trava);
            }
            $cfop = Cfop::doItem($contexto, (string) $item['T224_D024_Id'], (string) $item['T225_D009_Id'], (string) $item['T225_Flag_Origem_Produto'], (string) $item['T225_Flag_Destino_Produto']);
            if ($cfop === '') {
                $erros[] = sprintf(self::SEM_CFOP, (string) $item['T225_Codigo_Produto']);
                continue;
            }
            $aliquotas = Aliquotas::doItem($contexto, $id, $cfop);
            if ($aliquotas['erro'] !== '' || $aliquotas['passos'] === array()) {
                $erros[] = $aliquotas['erro'] ?: self::FALHA;
                continue;
            }
            $passos[] = array('UPDATE T225 SET T225_D006_Id = ?, T225_Flag_Pre_Cadastro = ?, T225_D037_Id = IFNULL(?, T225_D037_Id) WHERE T225_Id = ?',
                array($cfop, $item['D001_Flag_Pre_Cadastro'] ?? null, $item['D001_D037_Id'] ?? null, $id));
            foreach ($aliquotas['passos'] as $sql) {
                $passos[] = array($sql, array());
            }
            $passos[] = array("CALL T225_Gravar_Totalizacao('" . $id . "')", array());
        }
        if ($erros !== array()) {
            return $recusa(implode(' ', array_unique($erros)));
        }
        foreach (array_unique(array_map('strval', array_column($itens, 'T225_T224_Id'))) as $ordem) {
            foreach (self::refazerOrdem($ordem) as $sql) {
                $passos[] = array($sql, array());
            }
        }
        $antes = $banco->consultar('SELECT * FROM T225 WHERE T225_Id IN (' . $marcas . ')', $ids);
        if (!is_array($antes) || !$banco->iniciar()) {
            return $recusa(self::FALHA);
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return $recusa(self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return $recusa(self::FALHA);
        }
        $depois = $banco->consultar('SELECT * FROM T225 WHERE T225_Id IN (' . $marcas . ')', $ids);
        $anteriores = array_column($antes, null, 'T225_Id');
        foreach (is_array($depois) ? $depois : array() as $linha) {
            $auditoria = Auditoria::sql('U', 'T225', (string) $linha['T225_Id'], Auditoria::alterados($anteriores[$linha['T225_Id']] ?? array(), $linha), implode('; ', array_column($passos, 0)), $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        return array('ok' => true, 'chave' => '');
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
