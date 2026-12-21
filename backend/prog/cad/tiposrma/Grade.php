<?php

namespace Fx\Prog\Cad\Tiposrma;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D164')
            ->ordenar('D164_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D164_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D164_Tipo', 'Tipo RMA')
            ->filtro('D164_Tipo', 'Tipo')
            ->definicao();
    }
}
