<?php

namespace Fx\Prog\Cad\Produtosconfig;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C008', 'C008_Id')
            ->texto('C008_Tipo', 'Departamento', array('length' => array(15, 30)))
            ->definicao();
    }
}
