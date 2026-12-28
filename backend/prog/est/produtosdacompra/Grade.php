<?php

namespace Fx\Prog\Est\Produtosdacompra;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Cotacoes\Grade as DasCotacoes;

/**
 * Os produtos ativos da empresa (EST015.php:9606-9627). Ficam de fora a foto, o código do produto
 * no fornecedor (D083, que depende da cotação aberta) e as colunas que abrem outra janela.
 */
final class Grade implements Parte
{
    /** $onde: a condição a mais de quem reaproveita a lista. */
    public function __construct(private string $onde = '')
    {
    }

    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('D001')
            ->juntar('left join D049 on D049_D001_Id=D001_Id')
            ->juntar('left join D009 on D009_D049_Id=D049_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D037 on D037_Id=D001_D037_Id')
            ->juntar('left join D005 on D005_Id=D001_D005_Id')
            ->juntar('left join T066 on T066_D009_Id=D009_Id')
            ->juntar('left join D004 on D004_Id=T066_D004_Id')
            ->juntar('left join C007 on C007_Id=D009_C007_Id_Comprador')
            // EST015.php:9620.
            ->onde("D009_C004_Id = " . $contexto->empresa . " and D001_Flag_Ativo='S' and ifnull(D049_Modelo,'')!='0' and ifnull(D049_Flag_Ativo,'')!='N'");
        // EST015.php:9599-9603: a C031 separa o produto por empresa.
        if ($contexto->configuracao('SeparaProdutoPorEmpresa') === 'S') {
            $grade->onde('IF(D001_C004_Id > 0, D001_C004_Id = ' . $contexto->empresa . ', 1=1)');
        }
        if ($this->onde !== '') {
            $grade->onde($this->onde);
        }
        return $grade
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto ASC')
            ->coluna('D009_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D049_Modelo', 'Sub-item', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D001_Aplicacao', 'Referência')
            ->coluna('substr(D082_Marca,1,15) as D082_Marca', 'Marca')
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('concat(D005_Classificacao_Fiscal,"-",D005_Flag_Aplicacao) as D005_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('D009_Quantidade_Estoque_Liquido as Pedido', 'Estoque Líq', DasCotacoes::valor())
            ->coluna('(select sum(T066_Quantidade_Estoque) from T066 left join D004 on D004_Id=T066_D004_Id left join D146 ON D146_Id = D004_D146_Id where T066_D009_Id=D009_Id and UPPER(D146_Descricao)="LOJA") as Estoque', 'Est. Loja', DasCotacoes::valor())
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estoque Fora', DasCotacoes::valor())
            ->coluna('D009_Quantidade_OC', 'OC', DasCotacoes::valor())
            ->coluna('D004_Local', 'Locação')
            ->coluna('substr(C007_Primeiro_Nome,1,10) as C007_Primeiro_Nome', 'Comprador')
            // EST015.php:9670.
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('D001_Codigo_Produto', 'Código')
            ->filtro('D009_Quantidade_Estoque_Liquido', 'Estoque', 'numero')
            ->definicao();
    }
}
