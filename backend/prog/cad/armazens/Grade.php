<?php

namespace Fx\Prog\Cad\Armazens;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D146')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D146_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D146_Descricao', 'Armazém')
            ->coluna('D146_Flag_Principal', 'Principal', array('colunaEditar' => true))
            ->filtro('D146_Descricao', 'Armazém')
            ->definicao();
    }
}
