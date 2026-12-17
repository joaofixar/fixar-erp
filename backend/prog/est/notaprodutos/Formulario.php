<?php

namespace Fx\Prog\Est\Notaprodutos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * incluirProdutoNota (EST004.php:128). Escolher o produto preenche unidade, código do fornecedor
 * e NCM, como atualizarCamposProdutosNota (form_func-ajax.php:38).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T014', 'T014_Id')
            ->secao('Produto')
            ->busca('T014_D009_Id', 'Produto', 'est/produtosdacompra', array('largura' => 8, 'calcula' => true))
            ->texto('T014_Codigo_Produto', 'Código', array('readonly' => true, 'largura' => 4))
            ->texto('T014_Descricao_Produto', 'Descrição', array('maximo' => 120, 'largura' => 8))
            ->texto('T014_Codigo_Produto_Fornecedor', 'Código forn.', array('maximo' => 60, 'largura' => 4))
            ->escolhaDaBase('T014_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Unidade', '', true, array('largura' => 3))
            ->texto('T014_Classificacao_Fiscal', 'NCM', array('maximo' => 20, 'largura' => 3))
            ->valor('T014_Quantidade', 'Quantidade', 3, array('largura' => 3))
            ->valor('T014_Valor_Custo_Unitario', 'Preço', 4, array('largura' => 3))
            ->escolhaDaBase('T014_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE IFNULL(D006_Flag_Inativo, 'N') != 'S' AND D006_Flag_Venda_Compra_Outros != 'V' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            ->valor('T014_Aliquota_ICMS', 'ICMS %', 2, array('largura' => 3))
            ->valor('T014_Aliquota_IPI', 'IPI %', 2, array('largura' => 3))
            ->texto('T014_Flag_Origem_Produto', 'Origem', array('maximo' => 1, 'largura' => 2))
            ->campo('T014_T013_Id', 'hidden', 'Nota')
            ->obrigatorio('T014_D009_Id', 'T014_Quantidade')
            ->definicao();
    }
}
