<?php

namespace Fx\Prog\Cad\Pcpconfig;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D079')
            ->coluna('D079_Id', 'ID', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D079_Nome', 'Nome')
            ->coluna('D079_Custo_Minuto', 'Custo/Minuto', array('tipo' => 'numero', 'colunaCasasDecimais' => 3, 'colunaTotal' => false))
            ->filtro('D079_Nome', 'Nome')
            ->definicao();
    }
}
