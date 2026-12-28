<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O item da cotação: a carga do produto (atualizarCamposProdutos, src/hardness3/prog/est/est015/form_func-ajax.php:91-250),
 * a gravação do est015FormProdutos (form.php:919-993) e os gatilhos da configuracoes/T219.php.
 */
final class Regras extends Base
{
    public const LIGADO_A_VENDA = 'Item ligado a orçamento ou pedido de venda: o preço negociado ainda se recalcula pelo Hardness, altere por lá.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Itens::daEmpresa($contexto, $id) !== null;
    }

    /** Alterar o item ligado a venda recalcula o preço negociado (EST015::atualizarPrecoNegociado, T219.php:99-101), que não migrou. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $id = (string) $pedido->acaoId;
        $item = $id === '' ? null : Itens::daEmpresa($contexto, $id);
        return $item !== null && ((int) ($item['T219_T004_Id'] ?? 0) > 0 || (int) ($item['T219_T006_Id'] ?? 0) > 0) ? self::LIGADO_A_VENDA : null;
    }

    /** Ao escolher o produto, o que o est015CampoProcuraProduto.js preenche (linhas 11-44). Na gravação, nada. */
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        if ($campo !== 'T219_D009_Id') {
            return array();
        }
        return Itens::doProduto($contexto, (string) ($valores['T219_D009_Id'] ?? ''), (string) ($valores['T219_T218_Id'] ?? ''));
    }

    /**
     * form.php:926-947 e o insertAfter (T219.php:46-66): empresa, código e pré-cadastro do produto,
     * o item no fim da lista, os preços sem desconto, a totalização, o CFOP da cotação quando ela
     * não tem, a renumeração (grid.php:383-388) e a tarefa da venda ligada (ETC017.php:55-74).
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array|false
    {
        $aliquotas = self::cfopEAliquotas($contexto, $id);
        if ($aliquotas === false) {
            return false;
        }
        $cotacao = Itens::cotacaoDoItem($contexto, $id);
        return array_merge(
            $aliquotas,
            array(
                'UPDATE T219 LEFT JOIN D009 ON D009_Id = T219_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' SET T219_C004_Id = ' . $contexto->empresa . ', T219_Item = 9999, T219_Codigo_Produto = D001_Codigo_Produto, T219_Flag_Pre_Cadastro = D001_Flag_Pre_Cadastro'
                . ' WHERE T219_Id = ' . $id,
                Itens::precos($id),
                "CALL T219_Gravar_Totalizacao('" . $id . "')",
                'UPDATE T218 JOIN T219 ON T219_T218_Id = T218_Id SET T218_D006_Id = T219_D006_Id'
                . ' WHERE T219_Id = ' . $id . ' AND (T218_D006_Id IS NULL OR T218_D006_Id <= 0)',
            ),
            Itens::refazerCotacao($cotacao),
            Itens::tarefa($contexto, $cotacao),
        );
    }

    /**
     * form.php:936-979: sem CFOP, o da regra (com a origem e o destino do item); depois as alíquotas,
     * que leem o CFOP do item. Erro nas alíquotas (produto sem dados fiscais, NCM exigida) deixa o
     * item com o que foi digitado, como o legado, que já gravou o item quando avisa.
     */
    private static function cfopEAliquotas(Contexto $contexto, string $id): array|false
    {
        $linhas = $contexto->banco?->consultar('SELECT T219_D006_Id, T219_D009_Id, T219_Flag_Origem_Produto, T219_Flag_Destino_Produto, T218_D024_Id'
            . ' FROM T219 JOIN T218 ON T218_Id = T219_T218_Id WHERE T219_Id = ' . $id);
        $item = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if ($item === null) {
            return false;
        }
        $passos = array();
        $cfop = null;
        if ((int) ($item['T219_D006_Id'] ?? 0) <= 0) {
            $cfop = Cfop::doItem($contexto, (string) $item['T218_D024_Id'], (string) $item['T219_D009_Id'], (string) $item['T219_Flag_Origem_Produto'], (string) $item['T219_Flag_Destino_Produto']);
            $passos[] = 'UPDATE T219 SET T219_D006_Id = ' . ($cfop === '' ? '0' : $cfop) . ' WHERE T219_Id = ' . $id;
        }
        $aliquotas = Aliquotas::doItem($contexto, $id, $cfop);
        return array_merge($passos, $aliquotas['erro'] === '' ? $aliquotas['passos'] : array());
    }

    /**
     * O updateAfter (T219.php:74-102): os preços sem desconto, a totalização, o produto homologado
     * para o fornecedor (T241) e o código do produto no fornecedor (CAD002::definirCodigoFornecedor).
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array_merge(
            array(Itens::precos($id), "CALL T219_Gravar_Totalizacao('" . $id . "')"),
            Itens::refazerCotacao(Itens::cotacaoDoItem($contexto, $id)),
            Itens::homologar($id),
            Itens::codigoNoFornecedor($id),
        );
    }

    /** O deleteBefore (T219.php:105-109) totaliza antes de apagar; aqui depois, com o item fora. */
    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return Itens::refazerCotacao((string) ($registro['T219_T218_Id'] ?? ''));
    }
}
