<?php

namespace Fx\Prog\Est\Estoque;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** As listas da aba Produtos (cad020lista e cad019GridLocacao). */
final class Grade
{
    public static function produtos(Contexto $contexto): Definicao
    {
        $empresa = $contexto->empresa;
        // cad020/grid.php:21-40. O produto sem estoque nesta empresa continua na lista.
        return Construtor::de('D001')
            ->coluna('D001_Id', 'ID', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D049_Modelo', 'Sub-item')
            ->coluna('D001_Codigo_Barras', 'EAN')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D037_Unidade', 'Unidade')
            ->coluna('D009_Quantidade_Estoque', 'Estq.Físico')
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estoq.Líquido')
            ->coluna('D009_Quantidade_Estoque_Loja', 'Estq.Loja')
            ->coluna('D009_Quantidade_OC', 'Qte.OC')
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq.Fora')
            ->coluna("(SELECT GROUP_CONCAT(D004_Local SEPARATOR ', ') FROM D004 LEFT JOIN T066 ON T066_D004_Id = D004_Id WHERE T066_D009_Id = D009_Id) as locacao", 'Locação')
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D049_Modelo', 'Sub-item')
            ->filtro('D001_Codigo_Barras,D001_Codigo_Barra1', 'EAN')
            ->filtro('D001_Descricao_Produto,D001_Descricao_Ingles', 'Descrição')
            ->filtro('D082_Marca', 'Marca')
            ->filtro('C008_Tipo,C008_Id', 'Depto')
            ->filtro('D060_Descricao_Grupo,D060_Id', 'Setor')
            ->filtro('D009_Quantidade_Estoque', 'Estoque', 'numero')
            ->filtroObrigatorio()
            ->juntar('LEFT JOIN D049 ON D049_D001_Id = D001_Id')
            ->juntar('LEFT JOIN D009 ON D009_D049_Id = D049_Id')
            ->juntar('LEFT JOIN C008 ON C008_Id = D001_C008_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D060 ON D060_Id = D001_D060_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = D001_D037_Id')
            ->onde('(D009_C004_Id = ' . $empresa . ' OR D009_Id IS NULL)')
            ->onde("(D001_Flag_Ativo != 'N' OR D001_Flag_Ativo IS NULL)")
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto')
            ->definicao();
    }

    public static function locacoes(Contexto $contexto): Definicao
    {
        $empresa = $contexto->empresa;
        // cad019/grid.php:15-46. A locação sem produto nesta empresa continua na lista.
        return Construtor::de('D004')
            ->coluna('D004_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D004_Local', 'Local')
            ->coluna('D004_Flag_Somar_Estoque_Fisico', 'Somar Estoque')
            ->coluna('D004_Descricao', 'Descrição')
            ->coluna('D146_Descricao', 'Armazém')
            ->coluna("GROUP_CONCAT(CONCAT(D001_Codigo_Produto, ' - ', D001_Descricao_Produto, ' - Qte: ', T066.T066_Quantidade_Estoque) SEPARATOR ', ') as produtos", 'Produtos')
            ->filtro('D004_Local', 'Local', 'texto', true)
            ->filtro('D004_Descricao', 'Descrição')
            ->juntar('LEFT JOIN D146 ON D146_Id = D004_D146_Id')
            ->juntar('LEFT JOIN T066 ON T066_D004_Id = D004_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T066_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->onde('D004_C004_Id = ' . $empresa)
            ->onde('IFNULL(D009_C004_Id, ' . $empresa . ') = ' . $empresa)
            ->agrupar('D004_Id')
            ->ordenar('D004_Local')
            ->definicao();
    }
}
