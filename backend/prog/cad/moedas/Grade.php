<?php

namespace Fx\Prog\Cad\Moedas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D044')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D044_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D044_Moeda', 'Moeda')
            ->coluna('D044_Simbolo', 'Símbolo', array('colunaAlinhar' => 'center'))
            ->filtro('D044_Moeda', 'Moeda')
            ->filtro('D044_Simbolo', 'Símbolo')
            ->definicao();
    }
}
