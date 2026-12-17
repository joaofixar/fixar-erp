<?php

namespace Fx\Prog\Est\Cotacoesanalise;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * est015GridPrincipalAnalise (src/hardness3/prog/est/est015/grid.php:2532-2580): a cotação da empresa
 * enviada para análise (T218_Flag_Status_Liberacao 1) e não cancelada. O filtro por T218_Flag_Alcada
 * (2574) fica de fora: nada grava a coluna e o legado lê $g['c007'], que não existe.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T218')
            ->juntar('left join D024 on D024_Id=T218_D024_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T218_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Vendedor.C007_C007_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->onde("T218_Flag_Perdido != 'S'")
            ->onde("T218_Flag_Status_Liberacao = '1'")
            ->ordenar('T218_Id DESC')
            ->coluna('T218_Data_Emissao', 'Emissão', array('tipo' => 'data', 'estreita' => true))
            ->coluna('T218_Id', 'Número', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            ->coluna("if(T218_Flag_ACP='1','NF',if(T218_Flag_ACP='2','Romaneio',if(T218_Flag_ACP='3','ACP',if(T218_Flag_ACP='5','D1',if(T218_Flag_ACP='6','NFe','CF'))))) as Tipo_Documento", 'Doc', array('estreita' => true))
            ->coluna('T218_Valor_Total', 'Valor', DasCotacoes::total())
            ->coluna('T218_IPV', 'IPV', DasCotacoes::valor(4))
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Comprador')
            ->coluna('Supervisor.C007_Primeiro_Nome as Supervisor', 'Supervisor')
            ->coluna('T218_Observacao_Comercial', 'Observação comercial')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor')
            ->filtro('T218_Id', 'Cotação', 'numero')
            ->definicao();
    }
}
