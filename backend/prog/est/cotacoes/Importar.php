<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * Importar Ítens (est015ContentImportarOrcamento, est015/content.php:948-1000) e
 * EST015::importarOrcamento (EST015.php:2236-2363): os itens da cotação de origem entram nesta com o
 * produto (D009) da empresa da pessoa e o preço original recalculado pelo fornecedor desta cotação.
 * Diferenças: a conferência dos itens sem cadastro olha a origem e funciona (a do legado olha a
 * cotação de destino e compara D009_Id = 0, que nunca casa, EST015.php:2268-2286); grava numa
 * transação, sem o gravar_entidade.
 */
final class Importar
{
    public const ORIGEM = 'Digite o numero do orçamento';
    public const SEM_CADASTRO = 'Existem itens sem cadastro na empresa que estão sendo importados: ';
    public const SEM_ITENS = 'A cotação de origem não tem itens.';

    public static function itens(Contexto $contexto, string $cotacao, string $origem): array
    {
        $origem = trim($origem);
        if (!ctype_digit($origem)) {
            return array('ok' => false, 'erros' => array('origem' => self::ORIGEM));
        }
        $banco = $contexto->banco;
        $doProduto = ' FROM T219 LEFT JOIN D009 AS t1 ON T219_D009_Id = t1.D009_Id LEFT JOIN D049 ON D049_Id = t1.D009_D049_Id'
            . ' LEFT JOIN D009 AS t2 ON D049_Id = t2.D009_D049_Id AND t2.D009_C004_Id = ' . $contexto->empresa;
        $faltam = $banco?->consultar('SELECT T219_Codigo_Produto, T219_Descricao_Produto' . $doProduto . ' WHERE T219_T218_Id = ' . $origem . ' AND t2.D009_Id IS NULL');
        if (is_array($faltam) && $faltam !== array()) {
            return array('ok' => false, 'geral' => self::SEM_CADASTRO . implode(', ', array_map(static fn (array $l): string => $l['T219_Codigo_Produto'] . ' - ' . $l['T219_Descricao_Produto'], $faltam)));
        }
        $quantos = $banco?->consultar('SELECT COUNT(*) AS n FROM T219 WHERE T219_T218_Id = ' . $origem);
        if (!is_array($quantos) || (int) ($quantos[0]['n'] ?? 0) === 0) {
            return array('ok' => false, 'geral' => self::SEM_ITENS);
        }
        // EST015.php:2289-2351, com o cabeçalho desta cotação (D) no lugar do $mT218.
        $preco = "D009_Preco_Unitario(T219_D009_Id, D.T218_D024_Id, D009_IPV_ICMS(D.T218_C004_Id, D.T218_D024_Id, T219_D009_Id, D.T218_D006_Id, D.T218_D018_Id,"
            . " D.T218_Flag_Revenda_Consumidor, D.T218_Percentual_Comissao, D.T218_Flag_Acp, 1), IF(D.T218_Flag_Revenda_Consumidor = 'C', 1, 0), D.T218_D006_Id)";
        $especial = "D009_Origem_Preco(T219_D009_Id, D.T218_D024_Id, IF(D.T218_Flag_Revenda_Consumidor = 'C', 1, 0))";
        $passos = array_merge(array(
            'INSERT INTO T219 (T219_D005_Id, T219_D037_Id, T219_D006_Id, T219_T218_Id, T219_D024_Id, T219_D009_Id, T219_D004_Id, T219_D082_Id, T219_C004_Id, T219_Item,'
            . ' T219_Quantidade, T219_Descricao_Produto, T219_Observacao_Entrega, T219_Valor_Preco_Sem_Desconto_Unitario, T219_Valor_Preco_Unitario, T219_Valor_Preco_Original,'
            . ' T219_Percentual_Desconto, T219_Valor_Custo_Unitario, T219_Quantidade_Confirmada, T219_Numero_Orcamento_Venda, T219_Codigo_Produto, T219_Codigo_Substituto,'
            . ' T219_Marca, T219_Peso_Unitario, T219_Flag_Preco_Especial, T219_Classificacao_Fiscal)'
            . ' SELECT T219_D005_Id, T219_D037_Id, T219_D006_Id, ' . $cotacao . ', T219_D024_Id, t2.D009_Id, t2.D009_D004_Id, T219_D082_Id, ' . $contexto->empresa . ", 0,"
            . " T219_Quantidade, T219_Descricao_Produto, '', IF(" . $especial . " = 'O', " . $preco . ', T219_Valor_Preco_Sem_Desconto_Unitario), T219_Valor_Preco_Unitario,'
            . ' T219_Valor_Preco_Original, T219_Percentual_Desconto, T219_Valor_Custo_Unitario, T219_Quantidade_Confirmada, T219_Numero_Orcamento_Venda, T219_Codigo_Produto,'
            . ' T219_Codigo_Substituto, T219_Marca, T219_Peso_Unitario, ' . $especial . ', T219_Classificacao_Fiscal'
            . $doProduto . ' JOIN T218 AS D ON D.T218_Id = ' . $cotacao . ' WHERE T219_T218_Id = ' . $origem . ' ORDER BY T219_Item, T219_Id',
        ), Itens::refazerCotacao($cotacao));
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => Itens::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        return array('ok' => true, 'chave' => $cotacao);
    }
}
