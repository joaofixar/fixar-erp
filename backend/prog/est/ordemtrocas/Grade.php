<?php

namespace Fx\Prog\Est\Ordemtrocas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * est016gridTrocas (src/hardness3/prog/est/est016/grid.php:1514-1548). Quantidade, preço, operação
 * e observação se editam na lista, como lá. O preço total é o calculaPrecoTotalTroca
 * (grid_func-callback.php:165-168). P e T são PARTE PAGAMENTO e TROCA (159-162).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T222')
            ->juntar('LEFT JOIN D009 ON D009_Id = T222_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('JOIN T224 ON T224_Id = T222_T224_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->ordenar('T222_Id')
            ->coluna('T222_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca')
            ->coluna('T222_Quantidade', 'Qtde', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '3', 'colunaEditar' => true))
            ->coluna('T222_Valor_Preco_Unitario', 'Preço Unitário', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2', 'colunaEditar' => true))
            ->coluna('(T222_Quantidade*T222_Valor_Preco_Unitario) AS Valor_Total_Preco_Trocas', 'Preço Total', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2'))
            ->coluna('T222_Operacao', 'Operação', array('estreita' => true, 'colunaEditar' => true))
            ->coluna('T222_Observacao', 'Observação', array('colunaEditar' => true))
            ->definicao();
    }
}
