<?php

namespace Fx\Prog\Fis\Apolices;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // cad066/grid.php:235-260. A coluna Averbações (colunaAverbacoes) vira a lista filha da ficha.
        return Construtor::de('D173')
            // Só as das seguradoras da empresa atual, também aberta fora da ficha da seguradora.
            ->juntar('JOIN D172 ON D172_Id = D173_D172_Id')
            ->onde('D172_C004_Id = ' . Literal::texto((string) $contexto->empresa))
            ->ordenar('D173_Id')
            ->coluna('D173_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D173_Identificacao', 'Identificação')
            ->coluna('D173_Numero_Apolice', 'Número Apólice')
            ->coluna('D173_Data_Inicio', 'Data Início', array('tipo' => 'data'))
            ->coluna('D173_Data_Validade', 'Válido até', array('tipo' => 'data'))
            ->coluna('D173_Ramo', 'Ramo')
            // validaCampoStatusApolice (cad066/grid_func-callback.php:23-29).
            ->coluna("CASE D173_Flag_Ativo WHEN 'S' THEN 'ATIVO' WHEN 'N' THEN 'INATIVO' ELSE '' END AS fx_status", 'Status')
            // cad066/grid.php:285-292.
            ->filtro('D173_Id', 'Id')
            ->filtro('D173_Identificacao', 'Identificação')
            ->filtro('D173_Ramo', 'Ramo')
            ->filtro('D173_Numero_Apolice', 'Número Apólice')
            ->filtro('D173_Data_Validade', 'Data Validade', 'data')
            ->filtro('D173_Data_Inicio', 'Data Início', 'data')
            ->definicao();
    }
}
