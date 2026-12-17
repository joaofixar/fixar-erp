<?php

namespace Fx\Prog\Est\Ordemanalise;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Ordens\Grade as DasOrdens;

/**
 * A fila da análise de OC (est016GridPrincipalAnalise, src/hardness3/prog/est/est016/grid.php:2640-2700):
 * as OCs da empresa em análise (T224_Flag_Status 1) que a pessoa pode aprovar (Alcada::filtroDaFila).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T224')
            ->juntar('left join D024 on D024_Id=T224_D024_Id')
            ->juntar('left join D013 on D013_Id=T224_D013_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T224_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Vendedor.C007_C007_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->onde("T224_Flag_Status = '1'")
            ->onde(Alcada::filtroDaFila($contexto))
            ->ordenar('T224_Id DESC')
            ->coluna('T224_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T224_Id', 'OC', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T224_T218_Id', 'Cot', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            ->coluna('T224_Valor_Total_Produtos', 'Produtos', DasOrdens::valor())
            ->coluna('T224_Valor_Total_IPI', 'IPI', DasOrdens::valor())
            ->coluna('T224_Valor_Total_ICMS', 'ICMS', DasOrdens::valor())
            ->coluna('T224_Valor_ICMS_Substituicao_Retencao', 'ST', DasOrdens::valor())
            ->coluna('T224_Valor_Total', 'Valor total', DasOrdens::total())
            ->coluna("CASE T224_Flag_Alcada WHEN 'C' THEN 'Comprador' WHEN 'S' THEN 'Supervisor' WHEN 'D' THEN 'Diretoria' ELSE '' END as Alcada", 'Alçada', array('estreita' => true))
            ->coluna("concat(substr(D013_Nome_Contato,1,10),' ',ifnull(D013_DDD_Telefone_1,''),'-',ifnull(D013_Telefone_1,'')) as Contato", 'Contato')
            ->coluna('Vendedor.C007_Primeiro_Nome as Comprador', 'Comprador')
            ->coluna('Supervisor.C007_Primeiro_Nome as Supervisor', 'Supervisor')
            ->coluna('T224_Observacao_Comercial', 'Observação comercial')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Fornecedor', 'texto', true)
            ->filtro('T224_Id', 'O.C.', 'numero')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Comprador', 'texto', true)
            ->definicao();
    }
}
