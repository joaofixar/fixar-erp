<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Imp\Diprodutos\Regras as DoItemDaDi;

/**
 * O item da PO (imp005FormProdutoIncluir, src/hardness3/prog/imp/imp005/form.php:603-860), mais o que o Hardness só
 * edita na grade (grid.php:439-520): encerrar o saldo e a observação da divergência. Escolher o produto preenche o
 * resto (Regras::calcular).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $banco = $contexto->banco;
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        return Construtor::de('T296', 'T296_Id')
            ->secao('Produto')
            ->busca('T296_D009_Id', 'Produto', 'imp/produtosdadi', array('largura' => 6, 'calcula' => true))
            ->texto('T296_Descricao_Produto', 'Descrição inglês', array('maximo' => 120, 'largura' => 6))
            ->valor('T296_Quantidade', 'Quantidade', 3)
            ->escolhaDaBase('T296_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Descricao_Unidade', '', true, array('largura' => 3))
            ->valor('T296_Valor_Custo_Unitario', 'Preço unitário', 7)
            ->escolha('T296_Flag_ME', 'ME', $simNao, array('value' => 'S', 'largura' => 3))
            ->valor('T296_Peso_Kg_Liquido_Unitario', 'Peso unit. KG', 6)
            ->escolhaDaBase('T296_D005_Id', 'NCM', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal', 'ORDER BY D005_Classificacao_Fiscal', true, array('largura' => 3))
            ->texto('T296_Codigo_Produto_Fornecedor', 'Cód. fornecedor', array('maximo' => 20, 'largura' => 3))
            ->texto('T296_Valor_Adicao', 'Adição', array('maximo' => 10, 'largura' => 3))
            ->escolha('T296_T066_Id', 'Local', array('' => '...'), array('largura' => 3))
            ->dependeDeOpcoes('T296_T066_Id', 'T296_D009_Id', static fn (string $produto): array => DoItemDaDi::locais($banco, $produto))
            // O Hardness só a traz da Quotation; a coluna não aceita vazio.
            ->valor('T296_Quantidade_Container', 'Qtde container', 3, array('value' => '0,000'))
            ->escolha('T296_Flag_Finalizar_Compra', 'Encerrar o saldo', $simNao, array('value' => 'N', 'largura' => 3))
            ->texto('T296_Observacao_Divergencia', 'Obs. divergência', array('maximo' => 200, 'largura' => 6))
            ->secao('Impostos')
            ->valor('T296_Aliquota_Imposto_Importacao', 'II %')
            ->valor('T296_Aliquota_IPI', 'IPI %')
            ->valor('T296_Aliquota_PIS', 'PIS %')
            ->valor('T296_Aliquota_COFINS', 'COFINS %')
            ->valor('T296_Aliquota_ICMS', '% ICMS')
            ->valor('T296_Aliquota_ICMS_Presumido', '% ICMS presumido')
            ->valor('T296_Percentual_Reducao_ICMS', '% Redução ICMS')
            ->valor('T296_Percentual_Reducao_ICMS_Presumido', '% Redução ICMS presumido')
            ->valor('T296_Aliquota_ICMS_PIS_COFINS', '% ICMS PIS/COFINS')
            ->valor('T296_Aliquota_ICMS_Credito_Presumido', '% ICMS crédito presumido')
            ->valor('T296_Cotacao_CC', 'Cotação CC', 4)
            // Do produto; a PO é a da rota.
            ->campo('T296_Codigo_Produto', 'hidden', 'Código')
            ->campo('T296_T295_Id', 'hidden', 'PO')
            // configuracoes/T296.php, restricaoIncluirUpdate.
            ->obrigatorio('T296_D009_Id')
            ->existe('T296_D009_Id', 'D009_Id')
            ->validar('T296_Quantidade', 'maiorQueZero')
            ->definicao();
    }
}
