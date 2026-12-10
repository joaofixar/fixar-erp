<?php

namespace Fx\Prog\Cad\Feriadodatas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** As datas da tabela de feriado (D207), legado cad030DataFeriados (prog/cad/cad030/grid.php:804-885). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D207')
            ->coluna('D207_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D207_Data', 'Data', array('tipo' => 'data'))
            ->coluna('D207_Descricao_Feriado', 'Feriado', array('titulo' => true))
            ->ordenar('D207_Data')
            ->definicao();
    }
}
