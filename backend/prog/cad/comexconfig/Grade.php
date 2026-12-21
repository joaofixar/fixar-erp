<?php

namespace Fx\Prog\Cad\Comexconfig;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D118')
            ->juntar('left join D030 on D030_Id=D118_D030_Id')
            ->coluna('D118_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D118_Nome', 'Porto')
            ->coluna('D118_Cidade', 'Cidade')
            ->coluna('D118_Estado', 'Estado')
            ->coluna('D118_D030_Id', 'País', array('colunaExibir' => false))
            ->coluna('D030_Nome_Pais', 'País')
            ->filtro('D118_Nome', 'Porto')
            ->filtro('D118_Cidade', 'Cidade')
            ->filtro('D118_Estado', 'Estado')
            ->filtro('D030_Nome_Pais', 'País')
            ->definicao();
    }
}
