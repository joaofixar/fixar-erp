<?php

namespace Fx\Prog\Fis\Cidades;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // fis005/grid.php:9-60.
        return Construtor::de('D020')
            ->juntar('left join D018 on D018_Id=D020_D018_Id')
            ->juntar('left join D022 on D022_Id=D020_D022_Id')
            ->coluna('D020_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D018_UF', 'UF')
            ->coluna('D020_Nome_Cidade', 'Cidade')
            ->coluna('D020_Codigo_IBGE', 'IBGE')
            ->coluna('D022_Nome_Empresa', 'Trans. Padrão')
            ->filtro('D018_UF', 'UF')
            ->filtro('D020_Nome_Cidade', 'Cidade')
            ->filtro('D020_Codigo_IBGE', 'Código IBGE', 'numero')
            ->filtro('D022_Nome_Empresa', 'Trans. Padrão')
            ->definicao();
    }
}
