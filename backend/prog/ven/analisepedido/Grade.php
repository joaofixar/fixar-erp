<?php

namespace Fx\Prog\Ven\Analisepedido;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Analise;

/**
 * A fila do ven013 (src/hardness3/prog/ven/ven013/grid.php:22-67): os pedidos da empresa em
 * Analise Com. (T005_Flag_Status 13) da alçada de quem está na sessão. As colunas escondidas do
 * legado (pedido, NF, situação) e os joins delas ficam de fora.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T005')
            ->juntar('left join D024 on D024_Id=T005_D024_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Vendedor.C007_C007_Id')
            ->onde(Analise::naFila($contexto, Analise::PEDIDO))
            // O mais antigo primeiro: é uma fila.
            ->ordenar('T005_Id ASC')
            ->coluna('T005_Id', 'Pedido', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T005_Flag_Alcada', 'Alçada', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna(Analise::doc('T005') . ' as Doc', 'Doc', array('estreita' => true))
            ->coluna("T005_Valor_Total as Total", 'Valor', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            // O legado grava o motivo com HTML (VEN001::verificaAlcadaNovo): a lista mostra só o texto.
            ->coluna("TRIM(REGEXP_REPLACE(T005_Motivo_Pedido_Liberacao, '<[^>]*>', ' ')) as Motivo", 'Motivo')
            ->coluna("FORMAT(T005_IPV, 4, 'de_DE') as IPV", 'IPV', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('Supervisor.C007_Primeiro_Nome as Supervisor', 'Supervisor', array('estreita' => true))
            ->coluna('T005_Observacao_Comercial', 'Observação comercial')
            ->filtro('T005_Id', 'Pedido', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T005_Data_Emissao', 'Emissão', 'data')
            ->definicao();
    }
}
