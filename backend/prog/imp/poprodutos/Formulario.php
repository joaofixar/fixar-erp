<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Imp\Diprodutos\Regras as DoItemDaDi;

/**
 * O item da PO (imp005FormProdutoIncluir, src/hardness3/prog/imp/imp005/form.php:603-832), mais o que o Hardness só
 * edita na grade (grid.php:439-520): encerrar o saldo e a observação da divergência. Escolher o produto preenche o
 * resto (Regras::calcular).
 */
class Formulario implements Parte
{
    protected const COMPRA = Compra::Po;

    public function definicao(Contexto $contexto): Definicao
    {
        $banco = $contexto->banco;
        $n = static::COMPRA->traduzir(...);
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        $formulario = Construtor::de($n('T296'), $n('T296_Id'))
            ->secao('Produto')
            ->busca($n('T296_D009_Id'), 'Produto', 'imp/produtosdadi', array('largura' => 6, 'calcula' => true))
            ->texto($n('T296_Descricao_Produto'), 'Descrição inglês', array('maximo' => 120, 'largura' => 6))
            ->valor($n('T296_Quantidade'), 'Quantidade', 3)
            ->escolhaDaBase($n('T296_D037_Id'), 'Unidade', 'D037', 'D037_Id', 'D037_Descricao_Unidade', '', true, array('largura' => 3))
            ->valor($n('T296_Valor_Custo_Unitario'), 'Preço unitário', 7)
            ->escolha($n('T296_Flag_ME'), 'ME', $simNao, array('value' => 'S', 'largura' => 3))
            ->valor($n('T296_Peso_Kg_Liquido_Unitario'), 'Peso unit. KG', 6)
            ->escolhaDaBase($n('T296_D005_Id'), 'NCM', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal', 'ORDER BY D005_Classificacao_Fiscal', true, array('largura' => 3))
            ->texto($n('T296_Codigo_Produto_Fornecedor'), 'Cód. fornecedor', array('maximo' => 20, 'largura' => 3))
            ->texto($n('T296_Valor_Adicao'), 'Adição', array('maximo' => 10, 'largura' => 3))
            ->escolha($n('T296_T066_Id'), 'Local', array('' => '...'), array('largura' => 3))
            ->dependeDeOpcoes($n('T296_T066_Id'), $n('T296_D009_Id'), static fn (string $produto): array => DoItemDaDi::locais($banco, $produto))
            // O Hardness só a traz da Quotation; a coluna não aceita vazio.
            ->valor($n('T296_Quantidade_Container'), 'Qtde container', 3, array('value' => '0,000'))
            ->escolha($n('T296_Flag_Finalizar_Compra'), 'Encerrar o saldo', $simNao, array('value' => 'N', 'largura' => 3));
        if (static::COMPRA === Compra::Po) {
            $formulario->texto('T296_Observacao_Divergencia', 'Obs. divergência', array('maximo' => 200, 'largura' => 6));
        }
        return $formulario
            ->secao('Impostos')
            ->valor($n('T296_Aliquota_Imposto_Importacao'), 'II %')
            ->valor($n('T296_Aliquota_IPI'), 'IPI %')
            ->valor($n('T296_Aliquota_PIS'), 'PIS %')
            ->valor($n('T296_Aliquota_COFINS'), 'COFINS %')
            ->valor($n('T296_Aliquota_ICMS'), '% ICMS')
            ->valor($n('T296_Aliquota_ICMS_Presumido'), '% ICMS presumido')
            ->valor($n('T296_Percentual_Reducao_ICMS'), '% Redução ICMS')
            ->valor($n('T296_Percentual_Reducao_ICMS_Presumido'), '% Redução ICMS presumido')
            ->valor($n('T296_Aliquota_ICMS_PIS_COFINS'), '% ICMS PIS/COFINS')
            ->valor($n('T296_Aliquota_ICMS_Credito_Presumido'), '% ICMS crédito presumido')
            ->valor($n('T296_Cotacao_CC'), 'Cotação CC', 4)
            // Do produto; o documento é o da rota.
            ->campo($n('T296_Codigo_Produto'), 'hidden', 'Código')
            ->campo($n('T296_T295_Id'), 'hidden', static::COMPRA->nome())
            // configuracoes/T296.php:99.
            ->obrigatorio($n('T296_D009_Id'))
            ->existe($n('T296_D009_Id'), 'D009_Id')
            ->validar($n('T296_Quantidade'), 'maiorQueZero')
            ->definicao();
    }
}
