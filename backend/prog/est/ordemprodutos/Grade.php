<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Os itens da OC (est016grid02, src/hardness3/prog/est/est016/grid.php:311-723), com as colunas que o
 * legado mostra, como os produtos da cotação. A OC vem da ficha (Tela\Filha). Ficam de fora a foto, as
 * colunas que abrem outra janela, as da Reforma Tributária e as de venda ligada (ticket 23).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T225')
            ->juntar('LEFT JOIN T224 ON T224_Id=T225_T224_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id=T225_D037_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id=T225_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id=D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id=D049_D082_Id')
            ->juntar('LEFT JOIN D006 ON D006_Id=T225_D006_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id=T225_D005_Id')
            ->juntar("LEFT JOIN T014 ON T014_T225_Id=T225_Id AND T014_Flag_Cancelada != 'S'")
            ->juntar("LEFT JOIN T013 ON T013_Id=T014_T013_Id AND T013_Flag_Cancelada != 'S'")
            ->juntar('LEFT JOIN T219 ON T219_Id=T225_T219_Id')
            ->juntar('LEFT JOIN T225A ON T225A_T225_Id=T225_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->agrupar('T225_Id')
            // grid.php:321-327: renumera e lista na ordem do item.
            ->ordenar('T225_Item, T225_Id')
            ->coluna('T225_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T225_Item', 'It', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T225_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D049_Modelo', 'Sub-item', array('estreita' => true))
            ->coluna('T225_Codigo_Substituto', 'Cód.Forn', array('estreita' => true))
            ->coluna('T225_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('SUBSTRING(D082_Marca,1,15) as D082_Marca', 'Marca')
            ->coluna('D049_Flag_Tipo', 'TP', array('estreita' => true))
            ->coluna('concat(D006_Codigo_CFOP," (",D006_Id,")") as D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna("concat(D005_Classificacao_Fiscal,'-',D005_Flag_Aplicacao) as D005_Classificacao_Fiscal", 'NCM', array('estreita' => true))
            ->coluna('T225_Flag_Origem_Produto', 'Orig', array('estreita' => true))
            ->coluna('T225_Flag_Destino_Produto', 'Dest', array('estreita' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('D009_Quantidade_Estoque', 'Estoq', DasCotacoes::valor())
            ->coluna('T225_Quantidade', 'Qtde', DasCotacoes::total(3))
            ->coluna('sum(T014_Quantidade)*count(distinct T014_Id)/count(*) as Qte_NF', 'Qte NF', DasCotacoes::valor())
            ->coluna('T225_Quantidade_Pendente_3(T225_Id) as Saldo', 'Saldo', DasCotacoes::valor())
            ->coluna('T225_Valor_Preco_Unitario', 'Unitário', DasCotacoes::valor(4))
            ->coluna('T225_Valor_Total_Preco', 'Total', DasCotacoes::total())
            ->coluna('T225_Aliquota_IPI', '%IPI', DasCotacoes::valor())
            ->coluna('T225_Aliquota_ICMS', '%ICM', DasCotacoes::valor())
            ->coluna('T225_Aliquota_ICMS_Diferenca_Aliquotas', '%DIFAL ICMS', DasCotacoes::valor())
            ->coluna('T225_Percentual_Reducao_ICMS', '%Red', DasCotacoes::valor())
            ->coluna('T225_Aliquota_PIS', '%PIS', DasCotacoes::valor())
            ->coluna('T225_Aliquota_COFINS', '%COFINS', DasCotacoes::valor())
            ->coluna('T225A_Aliquota_FCP', '%FCP', DasCotacoes::valor())
            ->coluna('T225_Observacao_Entrega', 'Entrega dias')
            ->coluna('T225_Observacao', 'Observação')
            ->coluna('T225_Valor_ICMS', 'ICMS R$', DasCotacoes::total())
            ->coluna('T225_Valor_ICMS_Diferenca_Aliquotas', 'DIFAL ICMS R$', DasCotacoes::total())
            ->coluna('T225_Valor_IPI', 'IPI R$', DasCotacoes::total())
            ->coluna('T225_Valor_ICMS_Substituicao_Retencao', 'ST R$', DasCotacoes::total())
            ->coluna('T225_Valor_PIS', 'PIS R$', DasCotacoes::total())
            ->coluna('T225_Valor_COFINS', 'COFINS R$', DasCotacoes::total())
            ->coluna('T225A_Valor_FCP', 'FCP R$', DasCotacoes::total())
            ->coluna('T225A_Valor_FCP_ST', 'FCP ST R$', DasCotacoes::total())
            ->coluna('(ifnull(T225_Valor_Frete,0)+ifnull(T225_Valor_Total_Frete,0)) as FreteTotal', 'Frete R$', DasCotacoes::total())
            ->coluna('T225_Valor_Financeiro', 'Finan R$', DasCotacoes::total())
            ->coluna('T225_Valor_Custo_Unitario', 'Custo', DasCotacoes::valor(4))
            ->coluna('T225_Valor_Preco_Venda', 'Preço venda', DasCotacoes::valor(4))
            ->coluna('D009_Valor_Custo_Medio_Unitario', 'Custo médio', DasCotacoes::valor(5))
            ->coluna('T225_Flag_ST', 'ST', array('estreita' => true))
            ->coluna('T225_ICMS_Inter_Estadual', '%ICMS IE', DasCotacoes::valor())
            ->coluna('T225_ST_ICMS_Interno', '%ICMS Int', DasCotacoes::valor())
            ->coluna('T225_ST_VA', 'MVA', DasCotacoes::valor())
            ->coluna('group_concat(distinct T013_Numero_Nota_Fiscal) as T013_Numero_Nota_Fiscal', 'NF')
            ->coluna('T219_T218_Id', 'Cotação', array('tipo' => 'numero', 'estreita' => true))
            ->definicao();
    }
}
