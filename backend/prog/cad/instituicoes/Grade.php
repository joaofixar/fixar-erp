<?php

namespace Fx\Prog\Cad\Instituicoes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D062')
            ->coluna('D062_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D062_Nome_Banco', 'Banco')
            ->coluna('D062_Numero_Banco', 'Número do Banco')
            ->filtro('D062_Nome_Banco', 'Banco')
            ->filtro('D062_Numero_Banco', 'Número do Banco')
            ->definicao();
    }
}
