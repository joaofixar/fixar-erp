<?php

namespace Fx\Prog\Cad\Tiposrma;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D164', 'D164_Id')
            ->texto('D164_Tipo', 'Tipo RMA', array('length' => array(50, 37)))
            ->definicao();
    }
}
