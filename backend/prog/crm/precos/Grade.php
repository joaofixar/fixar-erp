<?php

namespace Fx\Prog\Crm\Precos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * A tabela de preço por cliente (crm001GridTabelaPrecosClientes, grid.php:6865-6886).
 */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D161')
            ->juntar('left join D024 on D024_Id=D161_D024_Id')
            ->juntar('left join D160 on D161_Id=D160_D161_Id')
            ->onde(Carteira::filtro($contexto, 'D161_D024_Id') ?? '')
            ->agrupar('D024_Id')
            ->ordenar('D024_Nome_Empresa')
            ->coluna('D161_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna('COUNT(D160_Id) as Produtos', 'Produtos', array('tipo' => 'numero', 'estreita' => true))
            ->filtro('D024_Id', 'Código', 'numero', rapida: true)
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente', rapida: true)
            ->definicao();
    }
}
