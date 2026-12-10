<?php

namespace Fx\Prog\Cad\Feriados;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** As tabelas de feriado (D206), legado cad030Feriados (prog/cad/cad030/grid.php:709-803). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D206')
            ->coluna('D206_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D206_Flag_Ativo', 'Ativo', array('colunaAlinhar' => 'center'))
            ->coluna('D206_Descricao', 'Descrição', array('titulo' => true))
            ->definicao();
    }
}
