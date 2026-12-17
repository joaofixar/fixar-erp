<?php

namespace Fx\Prog\Est\Produtosdasnotasdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * srm001GridNotasFiscaisRecebidasProdutosFornecedor (srm001/grid.php:1549-1642). Os títulos
 * trocados do legado (desconto como ICMS ST, ST como Total IPI, grid.php:1566-1567) saem corrigidos,
 * como na aba Produtos da nota.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T014')
            ->juntar('left join T013 on T013_Id=T014_T013_Id')
            ->juntar('left join D024 on D024_Id=T013_D024_Id')
            ->juntar('left join T012 on T012_Id=T014_T012_Id')
            ->juntar('left join D009 on D009_Id=T014_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D001 on D001_Id=D049_D001_Id')
            ->juntar('left join D037 on D037_Id=D001_D037_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D006 on D006_Id=T014_D006_Id')
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            ->ordenar('T014_Id')
            ->coluna('T014_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T013_Data_Emissao', 'Emissão')
            ->coluna('T013_Numero_Nota_Fiscal', 'NF', array('titulo' => true))
            ->coluna('substr(D024_Nome_Empresa,1,20)', 'Fornecedor')
            ->coluna('T014_Codigo_Produto', 'Cód forn')
            ->coluna('D001_Codigo_Produto', 'Nosso cód')
            ->coluna('T014_Descricao_Produto', 'Descrição')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('T014_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('T014_Quantidade', 'Qte', array('tipo' => 'numero', 'colunaCasasDecimais' => '3'))
            ->coluna('T014_Valor_Custo_Unitario', 'Preço', array('tipo' => 'numero', 'colunaCasasDecimais' => '6'))
            ->coluna('T014_Valor_Total_Custo', 'Total', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Valor_Total_Desconto', 'Desconto', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Valor_ICMS_Substituicao', 'ICMS ST', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Valor_Frete', 'Frete', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Valor_IPI', 'IPI', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Valor_ICMS', 'ICMS', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Aliquota_ICMS', 'Aliq. ICMS', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Percentual_Reducao_ICMS', 'Red. ICMS', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T014_Aliquota_IPI', 'Aliq. IPI', array('tipo' => 'numero', 'colunaCasasDecimais' => '2'))
            ->coluna('T012_T011_Id', 'OC', array('estreita' => true))
            ->filtro('T013_Numero_Controle', 'Controle')
            ->filtro('T013_Numero_Nota_Fiscal', 'N.F.')
            ->filtro('T013_Data_Emissao', 'Emissão', 'data')
            ->filtro('T013_Data_Entrada', 'Entrada', 'data')
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->filtro('T014_Codigo_Produto', 'Código produto')
            ->filtro('T014_Descricao_Produto', 'Descrição produto')
            ->filtroEscolha('T013_Flag_Cancelada', 'NF cancelada', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            ->definicao();
    }
}
