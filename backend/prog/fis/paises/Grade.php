<?php

namespace Fx\Prog\Fis\Paises;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D030')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            ->coluna('D030_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D030_Sigla_Pais', 'Sigla')
            ->coluna('D030_Nome_Pais', 'Nome País')
            ->coluna('D030_Codigo_Pais', 'Código País')
            ->coluna('D030_Codigo_Area', 'Código Área')
            ->filtro('D030_Sigla_Pais', 'Sigla')
            ->filtro('D030_Nome_Pais', 'Nome País')
            ->definicao();
    }
}
