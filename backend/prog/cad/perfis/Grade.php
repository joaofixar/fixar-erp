<?php

namespace Fx\Prog\Cad\Perfis;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C021')
            ->coluna('C021_Id', 'Id', array('chavePrimaria' => true))
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('C021_Nome_Perfil', 'Perfil')
            ->filtro('C021_Nome_Perfil', 'Perfil')
            ->definicao();
    }
}
