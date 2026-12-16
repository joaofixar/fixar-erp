<?php

namespace Fx\Prog\Est\Ordemservicomateriais;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * est016grid04 (src/hardness3/prog/est/est016/grid.php:803-830). Quantidade e unidade se editam na lista.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T149')
            ->juntar('LEFT JOIN D009 ON D009_Id = T149_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = T149_D037_Id')
            ->juntar('JOIN T230 ON T230_Id = T149_T230_Id')
            ->juntar('JOIN T224 ON T224_Id = T230_T224_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->ordenar('T149_Id')
            ->coluna('T149_Id', 'ID', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T149_Quantidade', 'Quantidade', array('tipo' => 'numero', 'estreita' => true, 'colunaEditar' => true))
            ->coluna('D037_Unidade', 'Unidade', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca', array('estreita' => true))
            ->definicao();
    }
}
