<?php

namespace Fx\Prog\Ven\Analiseorcamento;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Ven\Crm\Analise;

/**
 * A fila do ven005 (src/hardness3/prog/ven/ven005/grid.php:24-71): os orçamentos da empresa com
 * liberação pedida (T003_Flag_Status_Liberacao 1), não perdidos, da alçada de quem está na sessão.
 * As colunas escondidas do legado (pedido, NF, situação) e os joins delas ficam de fora.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T003')
            ->juntar('left join D024 on D024_Id=T003_D024_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T003_C007_Id_Vendedor_Interno')
            ->onde(Analise::naFila($contexto, Analise::ORCAMENTO))
            // O mais antigo primeiro: é uma fila.
            ->ordenar('T003_Id ASC')
            ->coluna('T003_Id', 'Orçamento', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T003_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T003_Flag_Alcada', 'Alçada', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente', array('titulo' => true))
            ->coluna(Analise::doc('T003') . ' as Doc', 'Doc', array('estreita' => true))
            ->coluna("T003_Valor_Total as Total", 'Valor total', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna("T003_Valor_Desconto as Desconto", 'Desconto total', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna("T003_Valor_Total_Confirmado as Confirmado", 'Valor confirmado', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna("T003_Valor_Desconto_Confirmado as DescontoConfirmado", 'Desconto confirmado', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            // O legado grava o motivo com HTML (VEN001::verificaAlcadaNovo): a lista mostra só o texto.
            ->coluna("TRIM(REGEXP_REPLACE(T003_Motivo_Pedido_Liberacao, '<[^>]*>', ' ')) as Motivo", 'Motivo')
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor', array('estreita' => true))
            ->coluna('T003_Observacao_Comercial', 'Observação comercial')
            ->filtro('T003_Id', 'Orçamento', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T003_Data_Emissao', 'Emissão', 'data')
            ->definicao();
    }
}
