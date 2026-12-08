<?php

namespace Fx\Prog\Cad\Produtosconfig;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C008')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('C008_Id', 'Código', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('C008_Tipo', 'Departamento')
            ->filtro('C008_Id', 'Código')
            ->filtro('C008_Tipo', 'Departamento')
            ->definicao();
    }
}
