<?php

namespace Fx\Prog\Est\Ordemservicoprocessos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * est016grid05 (src/hardness3/prog/est/est016/grid.php:902-926). Título e descrição se editam na lista.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T148')
            ->juntar('JOIN T230 ON T230_Id = T148_T230_Id')
            ->juntar('JOIN T224 ON T224_Id = T230_T224_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->ordenar('T148_Id')
            ->coluna('T148_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T148_Titulo', 'Título', array('titulo' => true, 'colunaEditar' => true))
            ->coluna('T148_Descricao', 'Descrição', array('colunaEditar' => true))
            ->definicao();
    }
}
