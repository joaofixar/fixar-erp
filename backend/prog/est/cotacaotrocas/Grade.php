<?php

namespace Fx\Prog\Est\Cotacaotrocas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * est015GridTrocas (src/hardness3/prog/est/est015/grid.php:838-924): quantidade, preço e operação se
 * editam na lista, como lá.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T222')
            ->juntar('JOIN T218 ON T218_Id = T222_T218_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T222_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->ordenar('T222_Id')
            ->coluna('T222_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca')
            ->coluna('T222_Quantidade', 'Qtde', DasCotacoes::total() + array('colunaEditar' => true))
            ->coluna('T222_Valor_Preco_Unitario', 'Preço unitário', DasCotacoes::valor() + array('colunaEditar' => true))
            ->coluna('(T222_Quantidade*T222_Valor_Preco_Unitario) AS Valor_Total_Preco_Trocas', 'Preço total', DasCotacoes::total())
            ->coluna('T222_Operacao', 'Operação', array('estreita' => true, 'colunaEditar' => true))
            ->coluna('T222_Observacao', 'Observação')
            ->definicao();
    }
}
