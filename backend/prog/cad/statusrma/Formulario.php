<?php

namespace Fx\Prog\Cad\Statusrma;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D162', 'D162_Id')
            ->texto('D162_Status', 'Status RMA', array('length' => array(50, 37)))
            ->definicao();
    }
}
