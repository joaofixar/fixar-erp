<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Os itens da PO (imp005GridProduto, src/hardness3/prog/imp/imp005/grid.php:439-613). A PO vem da ficha. Ficam de fora
 * a foto e as colunas escondidas. As de imposto, base e custo são as do último Calcular da PO.
 */
class Grade implements Parte
{
    protected const COMPRA = Compra::Po;

    public function definicao(Contexto $contexto): Definicao
    {
        $n = static::COMPRA->traduzir(...);
        $grade = Construtor::de($n('T296'))
            ->juntar($n('JOIN T295 ON T295_Id = T296_T295_Id'))
            ->juntar($n('LEFT JOIN D009 ON D009_Id = T296_D009_Id'))
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar($n('LEFT JOIN D005 ON D005_Id = T296_D005_Id'))
            ->juntar($n('LEFT JOIN T066 ON T066_Id = T296_T066_Id'))
            ->juntar('LEFT JOIN D004 ON D004_Id = T066_D004_Id')
            ->onde($n('T295_C004_Id = ') . $contexto->empresa)
            ->ordenar($n('T296_Id'))
            ->coluna($n('T296_Id'), 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna($n('T296_Codigo_Produto'), 'Código', array('estreita' => true))
            ->coluna($n('T296_Codigo_Produto_Fornecedor'), 'Cód. forn.', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna($n('T296_Descricao_Produto'), 'Descrição inglês')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna($n('T296_Quantidade'), 'Quantidade', DasCotacoes::total(3))
            ->coluna($n('T296_Quantidade_Saldo'), 'Saldo', DasCotacoes::total(3))
            ->coluna($n('T296_Flag_Finalizar_Compra'), 'Saldo encerrado', array('estreita' => true))
            ->coluna($n('T296_Valor_Custo_Unitario'), 'Unitário ME', DasCotacoes::valor(7))
            ->coluna($n('T296_Valor_Total_Custo'), 'Total ME', DasCotacoes::total())
            ->coluna($n('T296_Valor_Preco_Unitario_Nota_Fiscal'), 'NFe unit R$', DasCotacoes::valor(4))
            ->coluna($n('T296_Valor_Custo_Final_Unitario'), 'Custo unit R$', DasCotacoes::valor(4))
            ->coluna($n('T296_Peso_Kg_Liquido_Unitario'), 'Peso Kg unit', DasCotacoes::valor(6))
            ->coluna($n('T296_Peso_Kg_Liquido_Total'), 'Peso Kg total', DasCotacoes::total(6))
            ->coluna('D004_Local', 'Local')
            ->coluna($n('T296_Quantidade_Container'), 'Qtde container', DasCotacoes::valor())
            ->coluna($n('T296_Quantidade/NULLIF(T296_Quantidade_Container, 0) as TotalContainer'), 'Total container', DasCotacoes::valor());
        foreach (array(
            'T296_Valor_Total_Frete' => 'Frete R$', 'T296_Valor_Total_Seguro' => 'Seguro R$', 'T296_Valor_Aduaneira' => 'THC R$', 'T296_Valor_Total_AFRMM' => 'AFRMM R$', 'T296_Valor_Total_Despesas' => 'Outras R$',
            'T296_Valor_Total_Despesas_Aduaneira' => 'Aduaneiras R$', 'T296_Valor_Total_Despesas_Acessorias_Nota_Fiscal' => 'Acessórias R$', 'T296_Valor_Imposto_Importacao' => 'II R$', 'T296_Valor_IPI' => 'IPI R$',
            'T296_Valor_PIS' => 'PIS R$', 'T296_Valor_COFINS' => 'COFINS R$', 'T296_Valor_ICMS' => 'ICMS R$', 'T296_Valor_ICMS_Presumido' => 'ICMS pres. R$', 'T296_Valor_ICMS_Pagar' => 'ICMS pagar R$',
            'T296_Valor_Base_Imposto_Importacao' => 'Base II R$', 'T296_Valor_Base_IPI' => 'Base IPI R$', 'T296_Valor_Base_PIS' => 'Base PIS R$', 'T296_Valor_Base_COFINS' => 'Base COFINS R$', 'T296_Valor_Base_ICMS_Normal' => 'Base ICMS normal R$',
        ) as $coluna => $titulo) {
            $grade->coluna($n($coluna), $titulo, DasCotacoes::total(4));
        }
        $grade
            ->coluna($n('T296_Aliquota_Imposto_Importacao'), '%II', DasCotacoes::valor())
            ->coluna($n('T296_Aliquota_IPI'), '%IPI', DasCotacoes::valor())
            ->coluna($n('T296_Aliquota_PIS'), '%PIS', DasCotacoes::valor())
            ->coluna($n('T296_Aliquota_COFINS'), '%COFINS', DasCotacoes::valor())
            ->coluna($n('T296_Aliquota_ICMS'), '%ICMS', DasCotacoes::valor())
            ->coluna($n('T296_Aliquota_ICMS_Presumido'), '%ICMS presumido', DasCotacoes::valor());
        if (static::COMPRA === Compra::Po) {
            $grade
                ->coluna('T296_Flag_Produto_Divergencia', 'Divergência', array('estreita' => true))
                ->coluna('T296_Observacao_Divergencia', 'Obs. divergência')
                ->coluna('(SELECT T294_T293_Id FROM T294 WHERE T294_Id = T296_T294_Id) as Quotation', 'Quotation', array('estreita' => true));
        }
        return $grade->definicao();
    }
}
