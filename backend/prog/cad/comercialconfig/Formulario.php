<?php

namespace Fx\Prog\Cad\Comercialconfig;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D201', 'D201_Id')
            ->texto('D201_Descricao', 'Descrição', array('length' => array(60, 300)))
            ->definicao();
    }
}
