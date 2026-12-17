<?php

namespace Fx\Prog\Est\Geral;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A coleta do pedido (est002/grid.php:2438) continua editável nesta lista. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T005', 'T005_Id')
            ->escolha('T005_Flag_Coleta', 'Coleta', array('S' => 'Sim', 'N' => 'Não'))
            ->definicao();
    }
}
