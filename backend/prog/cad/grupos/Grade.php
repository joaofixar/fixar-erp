<?php

namespace Fx\Prog\Cad\Grupos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D046')
            ->ordenar('D046_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D046_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D046_Nome', 'Grupo')
            ->filtro('D046_Id', 'Id')
            ->filtro('D046_Nome', 'Nome')
            ->definicao();
    }
}
