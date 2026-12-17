<?php

namespace Fx\Prog\Est\Cotacoesdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * O srm001GridCotacoesFornecedor (src/hardness3/prog/srm/srm001/grid.php:8-312). Difere da lista das
 * cotações: sem o filtro de vendedor e só a OC não cancelada (T224_Flag_Status != '8'). O fornecedor
 * entra pela lista filha (T218_D024_Id). O filtro obrigatório do legado (srm001/grid.php:9) não entra:
 * o framework conta o fornecedor da filha como filtro (framework/src/Tela.php:27). Cancelar fica de fora.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T218')
            ->juntar('left join D024 on D024_Id=T218_D024_Id')
            ->juntar('left join D013 as Orcamento on Orcamento.D013_Id=T218_D013_Id')
            ->juntar('left join T219 on T219_T218_Id=T218_Id')
            ->juntar('left join T225 on T225_T219_Id=T219_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T218_C007_Id_Vendedor_Interno')
            ->juntar("left join T224 on T224_T218_Id=T218_Id AND T224_Flag_Status!='8'")
            ->juntar('left join T014 on T014_T225_Id = T225_Id')
            ->juntar('left join T013 on T013_Id=T014_T013_Id')
            ->juntar('left join D006 on D006_Id=T218_D006_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join T004 on T004_T219_Id=T219_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->agrupar('T218_Id')
            ->ordenar('T218_Id DESC')
            ->coluna('T218_Id', 'Cot', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T218_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T218_D024_Id', 'Cod.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            // srm001/grid.php:21: o contato com telefone e celular.
            ->coluna("concat(substr(Orcamento.D013_Nome_Contato,1,10),' ',ifnull(Orcamento.D013_DDD_Telefone_1,''),'-',ifnull(Orcamento.D013_Telefone_1,''),' ',ifnull(Orcamento.D013_DDD_Celular,''),'-',ifnull(Orcamento.D013_Celular,'')) as Contato", 'Contato')
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('count(distinct T219_Id) as Itens', 'Itens', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T218_Valor_Total_Produtos', 'Produtos', DasCotacoes::valor())
            ->coluna('T218_Valor_Total_IPI', 'IPI', DasCotacoes::valor())
            ->coluna('T218_Valor_Total_ICMS', 'ICMS', DasCotacoes::valor())
            ->coluna('T218_Valor_ST', 'ST', DasCotacoes::valor())
            ->coluna('T218_Valor_Total', 'Total', DasCotacoes::total())
            ->coluna(DasCotacoes::OC, 'O.C.')
            ->coluna("group_concat(distinct T013_Numero_Nota_Fiscal separator ', ') as NF", 'NF')
            ->coluna('T218_Data_Finalizado_Fornecedor', 'Fornecedor finalizou', array('estreita' => true))
            ->coluna('Vendedor.C007_Primeiro_Nome as Comprador', 'Comprador')
            ->coluna('group_concat(distinct T004_T003_Id) as Orcamento', 'Orçamento', array('estreita' => true))
            ->filtro('T218_Id', 'Cotação', 'numero')
            ->filtro('T218_Data_Emissao', 'Emissão', 'data')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Comprador')
            ->filtro('T218_Valor_Total', 'Valor total', 'numero')
            ->filtroEscolha('T218_Flag_Status_Orcamento', 'Status', array('F' => 'Finalizado', 'P' => 'Pendente', 'C' => 'Cancelado', 'V' => 'Vencido'), 'Todos')
            ->filtroEscolha('T218_Flag_Perdido', 'Cancelada', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            ->filtro('Orcamento.D013_Nome_Contato', 'Contato')
            ->definicao();
    }
}
