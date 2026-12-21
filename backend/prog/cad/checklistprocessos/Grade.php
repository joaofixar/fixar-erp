<?php

namespace Fx\Prog\Cad\Checklistprocessos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D122')
            ->coluna('D122_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D122_Descricao', 'Descrição')
            ->filtro('D122_Descricao', 'Descrição')
            ->definicao();
    }
}
