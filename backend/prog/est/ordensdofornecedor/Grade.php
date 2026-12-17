<?php

namespace Fx\Prog\Est\Ordensdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Ordens\Grade as Ordens;

/**
 * O srm001GridOrdensCompraFornecedor (src/hardness3/prog/srm/srm001/grid.php:313-558). Difere da lista
 * das OCs: sem o filtro de vendedor, o CFOP e as NFs vêm dos itens não cancelados, o valor pendente é
 * calculado item a item e há o % recebido. O fornecedor entra pela lista filha (T224_D024_Id). O
 * filtro obrigatório do legado não entra: o framework conta o fornecedor da filha como filtro
 * (framework/src/Tela.php:27). Cancelar e DANFE ficam de fora.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T224')
            ->juntar('left join D024 on D024_Id=T224_D024_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join C007 as comprador on comprador.C007_Id=T224_C007_Id_Vendedor_Interno')
            ->juntar('left join C007 as analista on analista.C007_Id=T224_Liberou_Alcada_C007_Id')
            ->juntar('left join D022 on D022_Id = T224_D022_Id')
            ->juntar('left join D013 on D013_Id=T224_D013_Id')
            ->juntar("left join T225 on T225_T224_Id=T224_Id AND T225_Flag_Cancelada != 'S'")
            ->juntar('left join D006 on D006_Id = T225_D006_Id')
            ->juntar('left join T014 on T014_T225_Id=T225_Id')
            ->juntar("left join T013 on T013_Id=T014_T013_Id and T013_Flag_Travar_Nota='S'")
            ->juntar('left join D009 on D009_Id=T225_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D001 on D001_Id=D049_D001_Id')
            // srm001/grid.php:390-391.
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->onde(Ordens::SEM_AGRUPADAS)
            ->agrupar('T224_Id')
            ->ordenar('T224_Id DESC')
            ->coluna('T224_Id', 'OC', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T224_T218_Id', 'Cot', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T224_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T224_D024_Id', 'Cód.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Razão social', array('titulo' => true))
            ->coluna("concat(substr(D013_Nome_Contato,1,10),' ',ifnull(D013_DDD_Telefone_1,''),'-',ifnull(D013_Telefone_1,''),' ',ifnull(D013_DDD_Celular,''),'-',ifnull(D013_Celular,'')) as Contato", 'Contato')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->coluna('group_concat(distinct D006_Codigo_CFOP) as CFOP', 'CFOP', array('estreita' => true))
            ->coluna('T224_Valor_Total_Produtos', 'Produtos', Ordens::valor())
            ->coluna('T224_Valor_Total_IPI', 'IPI', Ordens::valor())
            ->coluna('T224_Valor_Total_ICMS', 'ICMS', Ordens::valor())
            ->coluna('T224_Valor_ICMS_Substituicao_Retencao', 'ST', Ordens::valor())
            ->coluna('T224_Valor_Total', 'Valor total', Ordens::total())
            ->coluna('sum(distinct concat(T225_Valor_Preco_Unitario*T225_Quantidade_Pendente_3(T225_Id),T225_Id)) as Valor_Pendente', 'Valor pend.', Ordens::total())
            ->coluna("(sum(distinct concat(ifnull(T014_Quantidade,'0.00000'),T014_Id))/sum(distinct concat(T225_Quantidade,T225_Id)))*100 as Recebido", '%Receb', Ordens::valor())
            ->coluna('T224_Nome_Status', 'Status')
            ->coluna(Ordens::DATA_STATUS, 'Data status', array('estreita' => true))
            ->coluna('group_concat(distinct T013_Numero_Nota_Fiscal) as NF', 'NF')
            ->coluna('comprador.C007_Primeiro_Nome as Comprador', 'Comprador')
            ->coluna('analista.C007_Primeiro_Nome as Analista', 'Analista')
            ->coluna('T224_Liberou_Alcada_Data', 'Data análise', array('estreita' => true))
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->filtro('T224_Id', 'OC', 'numero')
            ->filtro('T224_Data_Emissao', 'Emissão', 'data')
            ->filtro('comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('T224_Valor_Total', 'Valor total', 'numero')
            ->filtro('T224_Nome_Status', 'Status')
            ->filtro('T013_Numero_Nota_Fiscal', 'NF')
            ->filtro('D001_Codigo_Produto, D001_Descricao_Produto', 'Produto')
            ->filtro('D006_Codigo_CFOP, D006_Descricao', 'CFOP')
            ->definicao();
    }
}
