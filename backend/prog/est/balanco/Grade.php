<?php

namespace Fx\Prog\Est\Balanco;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est003/grid.php:1181-1244. A chave é a locação: é ela que a célula grava. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D001')
            ->coluna('T066_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('D037_Unidade', 'Un')
            ->coluna('D004_Local', 'Locação')
            ->coluna('T066_Quantidade_Balanco', 'Quantidade', array('colunaEditar' => true, 'colunaCasasDecimais' => '2'))
            ->coluna('T066_Flag_Balanco', 'Contado', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            ->coluna('T066_Data_Balanco', 'Ult. Balanço')
            ->coluna('T066_Quantidade_Estoque', 'Estq.Loc', array('colunaCasasDecimais' => '2'))
            ->coluna('D009_Quantidade_Estoque', 'Estq.Fís')
            ->coluna('D009_Quantidade_Estoque_Liquido', 'Estq.Líq')
            ->coluna('D009_Quantidade_Estoque_Fora', 'Estq.Fora')
            ->coluna('D009_Quantidade_OC', 'Qte.OC')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D009_Frequencia_Venda', 'Freq. Venda')
            ->filtro('D001_Codigo_Produto', 'Código', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('D004_Local', 'Locação')
            ->filtro('D082_Marca', 'Marca')
            ->filtroObrigatorio()
            ->juntar('LEFT JOIN D049 ON D049_D001_Id = D001_Id')
            ->juntar('LEFT JOIN D009 ON D009_D049_Id = D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = D001_D037_Id')
            ->juntar('LEFT JOIN T066 ON T066_D009_Id = D009_Id')
            ->juntar('LEFT JOIN D004 ON D004_Id = T066_D004_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("(D001_Flag_Ativo != 'N' OR D001_Flag_Ativo IS NULL)")
            ->ordenar('D001_Codigo_Produto')
            ->definicao();
    }
}
