<?php

namespace Fx\Prog\Crm\Itenspreco;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * Os preços dos produtos da tabela do cliente (crm001GridTabelaPrecos, grid.php:6528-6557).
 */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        $empresa = (string) $contexto->empresa;
        if (ctype_digit($empresa) !== true) {
            $empresa = '0';
        }
        return Construtor::de('D160')
            ->juntar('left join D024 on D024_Id=D160_D024_Id')
            ->juntar('left join C007 on C007_Id=D160_C007_Id')
            ->juntar('left join D009 on D009_Id=D160_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D001 on D001_Id=D049_D001_Id')
            ->onde('D009_C004_Id=' . Literal::texto($empresa))
            ->onde(Carteira::filtro($contexto, 'D160_D024_Id') ?? '')
            ->agrupar('D160_Id')
            ->ordenar('D001_Codigo_Produto')
            ->coluna('D160_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Cód. Produto', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D160_Valor_Preco', 'Preço', array('tipo' => 'numero', 'colunaCasasDecimais' => 5, 'estreita' => true))
            ->coluna('C007_Primeiro_Nome', 'Usuário', array('estreita' => true))
            ->coluna('D160_Data_Hora', 'Atualização', array('tipo' => 'data', 'estreita' => true))
            ->filtro('D160_D161_Id', 'Tabela', 'numero')
            ->filtro('D001_Codigo_Produto', 'Código', rapida: true)
            ->filtro('D001_Descricao_Produto', 'Descrição', rapida: true)
            ->filtroObrigatorio()
            ->definicao();
    }
}
