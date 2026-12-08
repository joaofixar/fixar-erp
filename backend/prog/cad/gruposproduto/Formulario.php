<?php

namespace Fx\Prog\Cad\Gruposproduto;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D003', 'D003_Id')
            ->texto('D003_Nome_Linha', 'Grupo', array('length' => array(33, 60)))
            ->campo('D003_Integrado_Tray', 'hidden', 'Integrado Tray', array('value' => 'N'))
            ->definicao();
    }
}
