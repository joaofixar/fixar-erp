<?php

namespace Fx\Prog\Imp\Diprodutos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O item da D.I. (imp003FormProdutoIncluir, src/hardness3/prog/imp/imp003/form.php:826-1068), mais o que o Hardness
 * só edita na grade (grid.php:424-620): o item da adição, o frete, o acréscimo, a validade e o crédito no estoque.
 * Escolher o produto preenche o resto (Regras::calcular).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $banco = $contexto->banco;
        $simNao = array('S' => 'Sim', 'N' => 'Não');
        return Construtor::de('T055', 'T055_Id')
            ->secao('Produto')
            ->busca('T055_D009_Id', 'Produto', 'imp/produtosdadi', array('largura' => 6, 'calcula' => true))
            ->texto('T055_Descricao_Produto', 'Descrição', array('maximo' => 200, 'largura' => 6))
            ->valor('T055_Quantidade', 'Quantidade', 3)
            ->escolhaDaBase('T055_D037_Id', 'Unidade', 'D037', 'D037_Id', 'D037_Descricao_Unidade', '', true, array('largura' => 3))
            ->valor('T055_Valor_Custo_Unitario', 'Preço unitário', 7)
            ->escolha('T055_Flag_ME', 'ME', $simNao, array('value' => 'S', 'largura' => 3))
            ->valor('T055_Peso_Kg_Liquido_Unitario', 'Peso unit. KG', 6)
            ->escolhaDaBase('T055_D005_Id', 'NCM', 'D005', 'D005_Id', 'D005_Classificacao_Fiscal', 'ORDER BY D005_Classificacao_Fiscal', true, array('largura' => 3))
            ->texto('T055_Valor_Adicao', 'Adição', array('maximo' => 10, 'largura' => 3))
            ->texto('T055_Adicao_Item', 'Item da adição', array('maximo' => 5, 'largura' => 3))
            ->texto('T055_Item_Ac_Drawback', 'AC Drawback', array('maximo' => 20, 'largura' => 3))
            ->escolha('T055_T066_Id', 'Local', array('' => '...'), array('largura' => 3))
            ->dependeDeOpcoes('T055_T066_Id', 'T055_D009_Id', static fn (string $produto): array => Regras::locais($banco, $produto))
            ->escolha('T055_T270_Id', 'L.I.', array('' => '...'), array('largura' => 3))
            ->dependeDeOpcoes('T055_T270_Id', 'T055_T075_Id', static fn (string $di): array => Regras::lis($banco, $di))
            ->data('T055A_Data_Validade', 'Validade')
            ->escolha('T055A_Flag_Credita_Estoque', 'Credita estoque', $simNao, array('value' => 'S', 'largura' => 3))
            ->secao('Impostos')
            ->valor('T055_Aliquota_Imposto_Importacao', 'II %')
            ->valor('T055_Aliquota_IPI', 'IPI %')
            ->valor('T055_Aliquota_PIS', 'PIS %')
            ->valor('T055_Aliquota_COFINS', 'COFINS %')
            ->valor('T055_Aliquota_ICMS', '% ICMS')
            ->valor('T055_Aliquota_ICMS_Presumido', '% ICMS presumido')
            ->valor('T055_Percentual_Reducao_ICMS', '% Redução ICMS')
            ->valor('T055_Percentual_Reducao_ICMS_Presumido', '% Redução ICMS presumido')
            ->valor('T055_Aliquota_ICMS_PIS_COFINS', '% ICMS PIS/COFINS')
            ->valor('T055_Aliquota_ICMS_Credito_Presumido', '% ICMS crédito presumido')
            ->valor('T055_Percentual_Acrescimo_Impostos', '% Acréscimo de impostos')
            ->valor('T055_Cotacao_CC', 'Cotação CC', 4)
            ->escolha('T055_Flag_Frete', 'Rateia o frete', $simNao, array('value' => 'S', 'largura' => 3))
            // grid.php:511-515.
            ->escolha('T055_Flag_Calculo_Manual', 'Tipo cálculo', array('N' => 'Normal', 'I' => 'DUIMP', 'S' => 'Manual'), array('value' => 'N', 'largura' => 3))
            // Do produto (form_func-js.php:14-33); a D.I. é a da rota.
            ->campo('T055_Codigo_Produto', 'hidden', 'Código')
            ->campo('T055_Descricao_Produto_Ingles', 'hidden', 'Descrição inglês')
            ->campo('T055A_Largura', 'hidden', 'Largura')
            ->campo('T055A_Altura', 'hidden', 'Altura')
            ->campo('T055A_Comprimento', 'hidden', 'Comprimento')
            ->campo('T055_T075_Id', 'hidden', 'D.I.')
            // configuracoes/T055.php:78.
            ->obrigatorio('T055_D009_Id')
            ->existe('T055_D009_Id', 'D009_Id')
            ->validar('T055_Quantidade', 'maiorQueZero')
            ->definicao();
    }
}
