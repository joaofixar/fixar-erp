<?php

namespace Fx\Prog\Est\Ordemagregados;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * est016GridAgregados (src/hardness3/prog/est/est016/grid.php:2371-2393). Descrição, observação e
 * valor se editam na lista. O tipo (T209) fica oculto lá e entra só no formulário.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T204')
            ->juntar('JOIN T225 ON T225_Id = T204_T225_Id')
            ->juntar('JOIN T224 ON T224_Id = T225_T224_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->ordenar('T204_Id')
            ->coluna('T204_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T204_Descricao', 'Descrição', array('titulo' => true, 'colunaEditar' => true))
            ->coluna('T204_Observacao', 'Observação', array('colunaEditar' => true))
            ->coluna('T204_Valor_Unitario', 'Valor', array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => '2', 'colunaEditar' => true))
            ->definicao();
    }
}
