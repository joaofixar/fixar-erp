<?php

namespace Fx\Prog\Est\Retornados;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est002/grid.php:2968-3016, mais a empresa da sessão, que a aba antiga não filtrava. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T238')
            ->coluna('T005_Estoque_BOX', 'Box')
            ->coluna('T006_Codigo_Produto', 'Código')
            ->coluna('T006_Descricao_Produto', 'Descrição')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D037_Unidade', 'Unidade')
            ->coluna('D009_Quantidade_Estoque', 'Estoque Atual')
            ->coluna('T006_Quantidade', 'Qtd Para Separar')
            ->coluna('T238_Quantidade_Separacao', 'Qtd Separado')
            ->coluna('D004_Local', 'Local')
            ->coluna('T238_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->juntar('LEFT JOIN D004 ON D004_Id = T238_D004_Id')
            ->juntar('LEFT JOIN T006 ON T006_Id = T238_T006_Id')
            ->juntar('LEFT JOIN T005 ON T005_Id = T006_T005_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T006_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = D001_D037_Id')
            ->onde('T005_C004_Id = ' . $contexto->empresa
                . " AND T005_Flag_Status NOT IN ('1', '2', '10', '25', '3', '4', '5', '7', '8', '26')"
                . ' AND T006_Quantidade_Separacao > 0')
            ->ordenar('T006_T005_Id, T006_Codigo_Produto')
            ->definicao();
    }
}
