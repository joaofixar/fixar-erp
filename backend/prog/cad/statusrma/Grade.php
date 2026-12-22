<?php

namespace Fx\Prog\Cad\Statusrma;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D162')
            ->ordenar('D162_Id')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D162_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D162_Status', 'Status RMA')
            ->filtro('D162_Status', 'Status')
            ->definicao();
    }
}
