<?php

namespace Fx\Prog\Est\Loja;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** Preço, reabastecimento e histórico (est003/grid.php:1378, 1820, 1631 e 1692). */
final class Grade
{
    public static function precos(Contexto $contexto): Definicao
    {
        return Construtor::de('D001')
            ->coluna('D009_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Codigo_Barras', 'EAN')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('D009_Preco_Loja', 'Preço Loja', array('colunaCasasDecimais' => '2'))
            ->coluna('D009_Preco_Loja_Real', 'Novo Preço', array('colunaCasasDecimais' => '2'))
            ->coluna('((D009_Preco_Loja_Real - D009_Preco_Loja) / D009_Preco_Loja) * 100 as percentual', '%', array('colunaCasasDecimais' => '2'))
            ->coluna("(SELECT T066_Quantidade_Estoque FROM T066 LEFT JOIN D004 ON D004_Id = T066_D004_Id WHERE T066_D009_Id = D009_Id AND D004_Local = 'LOJA' LIMIT 1) as estoqueLoja", 'Estq. Loja', array('colunaCasasDecimais' => '2'))
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->juntar('LEFT JOIN D049 ON D049_D001_Id = D001_Id')
            ->juntar('LEFT JOIN D009 ON D009_D049_Id = D049_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("(D001_Flag_Ativo != 'N' OR D001_Flag_Ativo IS NULL)")
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto')
            ->definicao();
    }

    public static function reabastecimento(Contexto $contexto): Definicao
    {
        return Construtor::de('D009')
            ->coluna('D009_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna("(SELECT SUM(T001_Quantidade) FROM T001 AS venda LEFT JOIN T066 AS loc ON loc.T066_Id = venda.T001_T066_Id LEFT JOIN D004 AS local ON local.D004_Id = loc.T066_D004_Id WHERE venda.T001_D009_Id = D009_Id AND local.D004_Local = 'LOJA' AND venda.T001_Flag_Operacao = 'S') as vendido", 'Qtde Vendido')
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estoque')
            ->coluna('T066_Quantidade_Estoque', 'Estoque Loja')
            ->coluna('D009_Qtde_Reabastecimento_Loja', 'Qtde Repor')
            ->coluna("(SELECT GROUP_CONCAT(DISTINCT locacao.D004_Local) FROM T066 AS item LEFT JOIN D004 AS locacao ON locacao.D004_Id = item.T066_D004_Id WHERE item.T066_D009_Id = D009_Id) as locacao", 'Locação')
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('T001_Data_Lancamento', 'Data', 'data')
            ->filtroObrigatorio()
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN T066 ON T066_D009_Id = D009_Id')
            ->juntar('LEFT JOIN D004 ON D004_Id = T066_D004_Id')
            ->juntar('LEFT JOIN T001 ON T001_D009_Id = D009_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("D004_Local = 'LOJA'")
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto')
            ->definicao();
    }

    public static function historico(Contexto $contexto): Definicao
    {
        return Construtor::de('T239')
            ->coluna('T239_Processo_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T239_Data_Hora', 'Data')
            ->coluna('C007_Nome', 'Usuário')
            ->coluna('COUNT(*) as itens', 'Itens')
            ->filtro('T239_Data_Hora', 'Data', 'data')
            ->filtro('C007_Nome', 'Usuário')
            ->juntar('LEFT JOIN C007 ON C007_Id = T239_C007_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T239_D009_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->agrupar('T239_Processo_Id')
            ->ordenar('T239_Data_Hora DESC')
            ->definicao();
    }

    public static function itens(Contexto $contexto): Definicao
    {
        return Construtor::de('T239')
            ->coluna('T239_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('T239_Preco_Loja_Antigo', 'Preço Antigo', array('colunaCasasDecimais' => '2'))
            ->coluna('T239_Preco_Loja_Novo', 'Preço Novo', array('colunaCasasDecimais' => '2'))
            ->coluna('T239_Data_Hora', 'Data')
            ->coluna('C007_Nome', 'Usuário')
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtroObrigatorio()
            ->juntar('LEFT JOIN C007 ON C007_Id = T239_C007_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T239_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->ordenar('T239_Data_Hora DESC')
            ->definicao();
    }
}
