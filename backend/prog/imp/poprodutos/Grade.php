<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Os itens da PO (imp005GridProduto, src/hardness3/prog/imp/imp005/grid.php:439-613). A PO vem da ficha. Ficam de fora
 * a foto, as colunas escondidas e as de imposto, base e custo, que são do cálculo (ticket 14).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T296')
            ->juntar('JOIN T295 ON T295_Id = T296_T295_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T296_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D005 ON D005_Id = T296_D005_Id')
            ->juntar('LEFT JOIN T066 ON T066_Id = T296_T066_Id')
            ->juntar('LEFT JOIN D004 ON D004_Id = T066_D004_Id')
            ->onde('T295_C004_Id = ' . $contexto->empresa)
            ->ordenar('T296_Id')
            ->coluna('T296_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T296_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('T296_Codigo_Produto_Fornecedor', 'Cód. forn.', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T296_Descricao_Produto', 'Descrição inglês')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T296_Quantidade', 'Quantidade', DasCotacoes::total(3))
            ->coluna('T296_Quantidade_Saldo', 'Saldo', DasCotacoes::total(3))
            ->coluna('T296_Flag_Finalizar_Compra', 'Saldo encerrado', array('estreita' => true))
            ->coluna('T296_Valor_Custo_Unitario', 'Unitário ME', DasCotacoes::valor(7))
            ->coluna('T296_Valor_Total_Custo', 'Total ME', DasCotacoes::total())
            ->coluna('T296_Peso_Kg_Liquido_Unitario', 'Peso Kg unit', DasCotacoes::valor(6))
            ->coluna('T296_Peso_Kg_Liquido_Total', 'Peso Kg total', DasCotacoes::total(6))
            ->coluna('D004_Local', 'Local')
            ->coluna('T296_Quantidade_Container', 'Qtde container', DasCotacoes::valor())
            ->coluna('T296_Quantidade/NULLIF(T296_Quantidade_Container, 0) as TotalContainer', 'Total container', DasCotacoes::valor())
            ->coluna('T296_Aliquota_Imposto_Importacao', '%II', DasCotacoes::valor())
            ->coluna('T296_Aliquota_IPI', '%IPI', DasCotacoes::valor())
            ->coluna('T296_Aliquota_PIS', '%PIS', DasCotacoes::valor())
            ->coluna('T296_Aliquota_COFINS', '%COFINS', DasCotacoes::valor())
            ->coluna('T296_Aliquota_ICMS', '%ICMS', DasCotacoes::valor())
            ->coluna('T296_Aliquota_ICMS_Presumido', '%ICMS presumido', DasCotacoes::valor())
            ->coluna('T296_Flag_Produto_Divergencia', 'Divergência', array('estreita' => true))
            ->coluna('T296_Observacao_Divergencia', 'Obs. divergência')
            ->definicao();
    }
}
