<?php

namespace Fx\Prog\Fis\Averbacoes;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // cad066/grid.php:354-374.
        return Construtor::de('D174')
            // Só as das seguradoras da empresa atual, também aberta fora da ficha da apólice.
            ->juntar('JOIN D173 ON D173_Id = D174_D173_Id')
            ->juntar('JOIN D172 ON D172_Id = D173_D172_Id')
            ->onde('D172_C004_Id = ' . Literal::texto((string) $contexto->empresa))
            ->ordenar('D174_Id')
            ->coluna('D174_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D174_Descricao', 'Descrição')
            ->coluna('D174_Numero_Averbacao', 'Número Averbação')
            // cad066/grid.php:395-396.
            ->filtro('D174_Descricao', 'Descrição')
            ->filtro('D174_Numero_Averbacao', 'Número Averbação')
            ->definicao();
    }
}
