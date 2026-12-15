<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Os itens da cotação (est015GridProdutos, src/hardness3/prog/est/est015/grid.php:367-837), com as
 * colunas que o legado mostra. A cotação vem da ficha (Tela\Filha). Ficam de fora a foto, os
 * demonstrativos de CFOP, NCM e preço de venda e as colunas que abrem outra janela.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T219')
            ->juntar('LEFT JOIN T218 on T218_Id=T219_T218_Id')
            ->juntar('LEFT JOIN D009 on D009_Id=T219_D009_Id')
            ->juntar('LEFT JOIN D049 on D049_Id=D009_D049_Id')
            ->juntar('LEFT JOIN D001 on D001_Id=D049_D001_Id')
            ->juntar('LEFT JOIN D082 on D082_Id=D049_D082_Id')
            ->juntar('LEFT JOIN D037 on D037_Id=T219_D037_Id')
            ->juntar('LEFT JOIN D005 on D005_Id=T219_D005_Id')
            ->juntar('LEFT JOIN D006 on D006_Id=T219_D006_Id')
            ->juntar('LEFT JOIN T225 on T225_T219_Id=T219_Id')
            ->juntar('LEFT JOIN T219A on T219A_T219_Id=T219_Id')
            ->onde('T218_C004_Id = ' . $contexto->empresa)
            ->agrupar('T219_Id')
            // grid.php:383: na ordem do item.
            ->ordenar('T219_Item, T219_Id')
            ->coluna('T219_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T219_Item', 'It', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T219_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D049_Modelo', 'Sub-item', array('estreita' => true))
            ->coluna('T219_Codigo_Substituto', 'Cód.Forn', array('estreita' => true))
            ->coluna('T219_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('SUBSTRING(D082_Marca,1,15) as D082_Marca', 'Marca')
            ->coluna('D049_Flag_Tipo', 'TP', array('estreita' => true))
            ->coluna('concat(D006_Codigo_CFOP," (",D006_Id,")") as D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna("concat(D005_Classificacao_Fiscal,'-',D005_Flag_Aplicacao) as D005_Classificacao_Fiscal", 'NCM', array('estreita' => true))
            ->coluna('T219_Flag_Origem_Produto', 'Orig', array('estreita' => true))
            ->coluna('T219_Flag_Destino_Produto', 'Dest', array('estreita' => true))
            ->coluna('D037_Unidade', 'Un', array('estreita' => true))
            ->coluna('D009_Quantidade_Estoque', 'Estoq', DasCotacoes::valor())
            ->coluna('T219_Quantidade', 'Qtde', DasCotacoes::total(3))
            ->coluna('T219_Valor_Preco_Unitario', 'Preço', DasCotacoes::valor(4))
            ->coluna('T219_Valor_Total_Preco', 'Total', DasCotacoes::total())
            ->coluna('T225_T224_Id', 'O.C.', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T219_Aliquota_IPI', '%IPI', DasCotacoes::valor())
            ->coluna('T219_Aliquota_ICMS', '%ICM', DasCotacoes::valor())
            ->coluna('T219_Aliquota_ICMS_Diferenca_Aliquotas', '%DIFAL ICMS', DasCotacoes::valor())
            ->coluna('T219_Percentual_Reducao_ICMS', '%Red', DasCotacoes::valor())
            ->coluna('(round(T219_Valor_ST,2)/(round(T219_Valor_Total_Preco,2)+round(T219_Valor_IPI,2)))*100 as PercentualST', '% ST', DasCotacoes::valor())
            ->coluna('T219_Aliquota_PIS', '%PIS', DasCotacoes::valor())
            ->coluna('T219_Aliquota_COFINS', '%COFINS', DasCotacoes::valor())
            ->coluna('T219A_Aliquota_FCP', '%FCP', DasCotacoes::valor())
            ->coluna('T219_Observacao_Entrega', 'Entrega dias')
            ->coluna('T219_Observacao', 'Observação')
            ->coluna('T219_Valor_ICMS', 'ICMS R$', DasCotacoes::total())
            ->coluna('T219_Valor_ICMS_Diferenca_Aliquotas', 'DIFAL ICMS R$', DasCotacoes::total())
            ->coluna('T219_Valor_IPI', 'IPI R$', DasCotacoes::total())
            ->coluna('T219_Valor_ST', 'ST R$', DasCotacoes::total())
            ->coluna('T219_Valor_PIS', 'PIS R$', DasCotacoes::total())
            ->coluna('T219_Valor_COFINS', 'COFINS R$', DasCotacoes::total())
            ->coluna('T219A_Valor_FCP', 'FCP R$', DasCotacoes::total())
            ->coluna('T219A_Valor_FCP_ST', 'FCP ST R$', DasCotacoes::total())
            ->coluna('(T219_Valor_Frete+T219_Valor_Frete_Total) as FreteTotal', 'Frete R$', DasCotacoes::total())
            ->coluna('T219_Valor_Financeiro', 'Finan R$', DasCotacoes::total())
            ->coluna('T219_Valor_Custo_Unitario', 'Custo', DasCotacoes::valor(4))
            ->coluna('T219_IPV', 'IPV', DasCotacoes::valor(4))
            ->coluna('T219_Valor_Preco_Venda', 'Venda', DasCotacoes::valor(4))
            ->definicao();
    }
}
