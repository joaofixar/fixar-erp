<?php

namespace Fx\Prog\Cad\Checklistprocessos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D122', 'D122_Id')
            ->texto('D122_Descricao', 'Descrição', array('length' => array(40, 60)))
            ->definicao();
    }
}
