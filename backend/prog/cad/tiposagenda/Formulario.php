<?php

namespace Fx\Prog\Cad\Tiposagenda;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D155', 'D155_Id')
            ->texto('D155_Tipo', 'Tipo')
            ->escolha('D155_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->definicao();
    }
}
