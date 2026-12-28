<?php

namespace Fx\Prog\Ven\Notasitens;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O item da nota (ven003FormIncluirProduto). Nenhuma alíquota se digita: o imposto sai do cálculo da
 * empresa pelo CFOP. Combustível, medicamento, DI e exportação com registro ficam de fora.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T008', 'T008_Id')
            ->secao('Produto')
            ->busca('T008_D009_Id', 'Produto', 'ven/produtosdavenda', array('largura' => 8, 'calcula' => true))
            ->escolhaDaBase('T008_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Unidade', '', true, array('largura' => 4))
            ->texto('T008_Descricao_Produto', 'Descrição', array('maximo' => 120, 'largura' => 12))
            ->valor('T008_Quantidade', 'Quantidade', 3, array('largura' => 3))
            ->valor('T008_Valor_Preco_Sem_Desconto_Unitario', 'Preço', 4, array('largura' => 3))
            ->escolhaDaBase('T008_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP,D006_Descricao', "WHERE IFNULL(D006_Flag_Inativo, 'N') != 'S' ORDER BY D006_Codigo_CFOP", true, array('largura' => 6))
            ->secao('Documento referenciado pelo item')
            ->texto('T008A_Chave_Acesso_DFe_Referenciado', 'Chave de acesso', array('maximo' => 44, 'largura' => 9))
            ->texto('T008A_Item_DFe_Referenciado', 'Nº do item', array('maximo' => 3, 'largura' => 3))
            ->campo('T008_T007_Id', 'hidden', 'Nota')
            ->obrigatorio('T008_D009_Id', 'T008_D037_Id', 'T008_Descricao_Produto', 'T008_Quantidade', 'T008_Valor_Preco_Sem_Desconto_Unitario', 'T008_D006_Id')
            ->definicao();
    }
}
