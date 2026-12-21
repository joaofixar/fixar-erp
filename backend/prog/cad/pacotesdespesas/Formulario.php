<?php

namespace Fx\Prog\Cad\Pacotesdespesas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D190', 'D190_Id')
            ->texto('D190_Tipo_Despesa', 'Pacote', array('length' => array(60, 100)))
            ->definicao();
    }
}
