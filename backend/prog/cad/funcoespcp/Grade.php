<?php

namespace Fx\Prog\Cad\Funcoespcp;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D078')
            ->coluna('D078_Id', 'ID', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D078_Nome', 'Nome')
            ->coluna('D078_Custo_Minuto', 'Custo/Minuto', array('tipo' => 'numero', 'colunaCasasDecimais' => 3, 'colunaTotal' => false))
            ->filtro('D078_Nome', 'Nome')
            ->definicao();
    }
}
