<?php

namespace Fx\Prog\Cad\Feriados;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D206', 'D206_Id')
            ->texto('D206_Descricao', 'Descrição')
            ->escolha('D206_Flag_Ativo', 'Ativo', array('S' => 'SIM', 'N' => 'NÃO'), array('value' => 'S'))
            ->definicao();
    }
}
