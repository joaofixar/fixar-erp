<?php

namespace Fx\Prog\Cad\Portadorespagar;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D031')
            ->coluna('D031_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D031_Portador', 'Portador')
            ->filtro('D031_Portador', 'Portador')
            ->definicao();
    }
}
