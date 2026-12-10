<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C021', 'C021_Id')
            ->texto('C021_Nome_Perfil', 'Perfil', array('length' => array(30, 60)))
            // src/hardness3/configuracoes/C021.php:2: restricaoIncluirUpdate de C021_Nome_Perfil.
            ->obrigatorio('C021_Nome_Perfil')
            ->definicao();
    }
}
