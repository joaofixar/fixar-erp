<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * M3 (est009GridComprasEstoqueModelo3, src/hardness3/prog/est/est009/grid.php:4220-4386): os itens dos
 * pedidos de venda da empresa. Ficam de fora os filtros do legado que citam tabelas fora do JOIN (T007,
 * C004 e supervisor, grid.php:4321, 4324 e 4329). O legado troca os títulos de Marca
 * e Ordem de compra (grid.php:4322-4323); aqui cada um tem o seu.
 */
final class Modelo3
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T006')
            ->juntar('left join D009 on D009_Id=T006_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D001 on D001_Id=D049_D001_Id')
            ->juntar('left join D006 on D006_Id=T006_D006_Id')
            ->juntar('left join D037 on D037_Id=T006_D037_Id')
            ->juntar('left join T005 on T005_Id=T006_T005_Id')
            ->juntar('left join D024 on D024_Id=T005_D024_Id')
            ->juntar('left join C008 on C008_Id=D001_C008_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            // grid.php:4274-4276.
            ->onde("D006_Flag_Venda_Compra_Outros = 'V'")
            ->onde('T006_C004_Id = ' . $contexto->empresa)
            ->onde('(T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)')
            // O pedido mais novo primeiro; os outros modelos ordenam pelo código.
            ->ordenar('T006_Id DESC')
            ->coluna('T006_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T005_Id', 'Pedido', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Data emissão', array('estreita' => true))
            ->coluna('T006_Codigo_Produto', 'Produto', array('estreita' => true))
            ->coluna('T006_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca', array('estreita' => true))
            ->coluna('T006_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('T006_Flag_Situacao_Tributaria', 'ST', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('T006_Quantidade', 'Quantidade', Grade::numero(2))
            ->coluna('T006_Valor_Preco_Sem_Desconto_Unitario', 'Preço unitário', Grade::numero(2))
            ->coluna('T006_Valor_Total_Preco_Sem_Desconto', 'Preço total', Grade::numero(2))
            ->coluna('T006_Aliquota_ICMS', '% ICMS', Grade::numero(2))
            ->coluna('T006_Aliquota_IPI', '% IPI', Grade::numero(2))
            ->coluna('T006_Aliquota_PIS', '% PIS', Grade::numero(2))
            ->coluna('T006_Aliquota_COFINS', '% COFINS', Grade::numero(2))
            ->coluna('T006_St_Va', 'MVA', Grade::numero(2))
            ->coluna('T006_Valor_ICMS', 'ICMS R$', Grade::numero(2))
            ->coluna('T006_Valor_IPI', 'IPI R$', Grade::numero(2))
            ->coluna('T006_Valor_PIS', 'PIS R$', Grade::numero(2))
            ->coluna('T006_Valor_COFINS', 'COFINS R$', Grade::numero(2))
            ->coluna('T006_Valor_ICMS_Substituicao_Retencao', 'ST R$', Grade::numero(2))
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor')
            ->filtro('T005_Id', 'Pedido', 'numero')
            ->filtro('T005_Data_Emissao', 'Emissão', 'data')
            ->filtro('T006_Descricao_Produto', 'Descrição')
            ->filtro('D024_Nome_Fantasia, D024_Nome_Empresa', 'Cliente')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            // O legado declara o CFOP como data (grid.php:4320); é texto.
            ->filtro('D006_Codigo_CFOP', 'CFOP')
            ->filtro('D082_Marca', 'Marca')
            // A marca de qualquer item do pedido (grid.php:4332-4337).
            ->filtro('(SELECT GROUP_CONCAT(DISTINCT(Marca.D082_Marca)) FROM T006 AS Itens LEFT JOIN D009 AS Estoque ON Estoque.D009_Id = Itens.T006_D009_Id'
                . ' LEFT JOIN D049 AS Variacao ON Variacao.D049_Id = Estoque.D009_D049_Id LEFT JOIN D082 AS Marca ON Marca.D082_Id = Variacao.D049_D082_Id'
                . ' WHERE Itens.T006_T005_Id = T005_Id)', 'Marca no pedido')
            ->filtro('T005_Ordem_Compra', 'Ordem de compra')
            ->filtro('D001_Codigo_Produto', 'Cód. produto')
            ->filtro('D001_Descricao_Produto', 'Descrição do cadastro')
            ->filtro('D009_Quantidade_Estoque_Liquido', 'Estoque líquido')
            ->filtro('T005_Status_Pedido(T005_Flag_Status[[VIRGULA]]1)', 'Status do pedido')
            ->filtro('(SELECT GROUP_CONCAT(DISTINCT(C008_Tipo)) FROM T006 AS Itens LEFT JOIN D009 AS Estoque ON Estoque.D009_Id = Itens.T006_D009_Id'
                . ' LEFT JOIN D049 AS Variacao ON Variacao.D049_Id = Estoque.D009_D049_Id LEFT JOIN D001 AS Produto ON Produto.D001_Id = Variacao.D049_D001_Id'
                . ' LEFT JOIN C008 AS Tipo ON Tipo.C008_Id = Produto.D001_C008_Id WHERE Itens.T006_T005_Id = T005_Id)', 'Tipo de produto')
            // grid.php:4222.
            ->filtroObrigatorio()
            ->definicao();
    }
}
