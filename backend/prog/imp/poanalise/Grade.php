<?php

namespace Fx\Prog\Imp\Poanalise;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * A fila da análise (imp005GridPrincipalAnalise, imp005/grid.php:1884-1950): as POs em análise da empresa, de quem
 * a pessoa supervisiona ou dela mesma, como na OC (no Hardness, pela letra da alçada). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T295')
            ->juntar('LEFT JOIN D024 ON D024_Id = T295_D024_Id')
            ->juntar('LEFT JOIN C007 AS comprador ON comprador.C007_Id = T295_C007_Id')
            ->juntar('LEFT JOIN C007 AS supervisor ON supervisor.C007_Id = comprador.C007_C007_Id')
            ->onde('T295_C004_Id = ' . $contexto->empresa)
            ->onde('T295_Flag_Status = 1')
            ->onde(Alcada::filtroDaFila($contexto))
            ->ordenar('T295_Data_Emissao, T295_Id')
            ->coluna('T295_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T295_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T295_Ordem_Compra', 'Purchase Order', array('titulo' => true, 'estreita' => true))
            ->coluna('T295_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T295_Nome_Status', 'Status', array('estreita' => true))
            ->coluna('T295_Valor_Total', 'Total ME', DasCotacoes::valor())
            ->coluna('comprador.C007_Primeiro_Nome as Comprador', 'Comprador')
            ->coluna('supervisor.C007_Primeiro_Nome as Supervisor', 'Supervisor')
            // Vazia na que voltou por mudança de valor: a conta sai no painel ao lado e na aprovação.
            ->coluna("CASE T295_Flag_Alcada WHEN 'C' THEN 'Comprador' WHEN 'S' THEN 'Supervisor' WHEN 'D' THEN 'Sem limite' ELSE 'A calcular' END as Alcada", 'Alçada', array('estreita' => true))
            ->filtro('T295_Id', 'Id', 'numero')
            ->filtro('T295_Ordem_Compra', 'Purchase Order', 'texto', true)
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor', 'texto', true)
            ->filtro('T295_Data_Emissao', 'Emissão', 'data')
            ->filtro('T295_Valor_Total', 'Total ME', 'numero')
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador', 'texto')
            ->definicao();
    }
}
