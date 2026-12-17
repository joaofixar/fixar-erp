<?php

namespace Fx\Prog\Est\Cotacaogrupo;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Por produto, cada fornecedor do grupo numa linha: cotação, prazo, custo, venda, os melhores e o
 * comprar, que se edita na lista (validaCampoComprarAnalise, grid_func-callback.php:591-612). O item
 * que já virou OC mostra a OC (T225), como lá, e não se edita (Regras).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T219')
            ->juntar('JOIN T218 ON T218_Id = T219_T218_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id = T218_D024_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T219_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN T225 ON T225_T219_Id = T219_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->ordenar('T219_Codigo_Produto, T219_Id')
            ->coluna('T219_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T219_Codigo_Produto', 'Código', array('titulo' => true))
            ->coluna('T219_Descricao_Produto', 'Descrição')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('T219_Quantidade', 'Qtde', DasCotacoes::total())
            ->coluna('T218_Id', 'Cot.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T219_Observacao_Entrega', 'Prazo')
            ->coluna('T219_Valor_Custo_Unitario', 'Custo', DasCotacoes::valor())
            ->coluna('T219_Valor_Preco_Venda', 'Venda', DasCotacoes::valor())
            ->coluna('T219_Flag_Melhor_Preco', 'Melhor preço', array('estreita' => true))
            ->coluna('T219_Flag_Melhor_Prazo', 'Melhor prazo', array('estreita' => true))
            ->coluna('T219_Flag_Comprar', 'Comprar', array('estreita' => true, 'colunaEditar' => true))
            ->coluna('T225_T224_Id', 'O.C.', array('tipo' => 'numero', 'estreita' => true))
            ->definicao();
    }
}
