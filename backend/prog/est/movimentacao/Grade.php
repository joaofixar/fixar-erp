<?php

namespace Fx\Prog\Est\Movimentacao;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * est003/grid.php:1954-1987. A data filtra o lançamento (T001), e a entrada e a saída
 * somam o que passou nesse período.
 */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D009')
            ->coluna('D009_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('(SELECT T001_Quantidade_Saldo FROM T001 AS anterior WHERE anterior.T001_D009_Id = D009_Id ORDER BY anterior.T001_Id DESC LIMIT 1) as anterior', 'Saldo Anterior')
            ->coluna("SUM(CASE WHEN T001_Flag_Operacao = 'E' THEN T001_Quantidade ELSE 0 END) as entrada", 'Qnt Entrada')
            ->coluna("SUM(CASE WHEN T001_Flag_Operacao = 'S' THEN T001_Quantidade ELSE 0 END) as saida", 'Qnt Saída')
            ->coluna('(SELECT T001_Quantidade_Saldo FROM T001 AS posterior WHERE posterior.T001_D009_Id = D009_Id ORDER BY posterior.T001_Id DESC LIMIT 1) as saldo', 'Saldo Posterior')
            ->coluna("SUM(CASE WHEN T001_Flag_Operacao = 'E' THEN T001_Quantidade WHEN T001_Flag_Operacao = 'S' THEN -T001_Quantidade ELSE 0 END) as diferenca", 'Diferença')
            ->filtro('T001_Data_Lancamento', 'Data', 'data')
            ->filtro('D001_Codigo_Produto', 'Cód Produto', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('D082_Marca', 'Marca')
            ->filtro('C008_Tipo,C008_Id', 'Departamento')
            ->filtro('D060_Descricao_Grupo,D060_Id', 'Setor')
            ->filtroObrigatorio()
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN C008 ON C008_Id = D001_C008_Id')
            ->juntar('LEFT JOIN D060 ON D060_Id = D001_D060_Id')
            ->juntar('LEFT JOIN T001 ON T001_D009_Id = D009_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto')
            ->definicao();
    }
}
