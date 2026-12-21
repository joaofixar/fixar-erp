<?php

namespace Fx\Prog\Cad\Tiposagenda;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D155')
            ->coluna('D155_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D155_Tipo', 'Tipo')
            ->coluna('D155_Flag_Ativo', 'Ativo', array('colunaEditar' => true))
            ->filtro('D155_Tipo', 'Tipo')
            ->definicao();
    }
}
