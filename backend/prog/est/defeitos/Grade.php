<?php

namespace Fx\Prog\Est\Defeitos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est003/grid.php:903-943. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T206')
            ->coluna('T206_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T206_Flag_Marcado', 'Marcado', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            ->coluna('T206_Data', 'Data')
            ->coluna('D001_Codigo_Produto', 'Produto')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('T206_Quantidade', 'Quantidade')
            ->coluna('T006_Quantidade_Pedidos(T206_Id, T206_D169_Id) as pedidos', 'Pedidos')
            ->coluna('D009_Quantidade_OE(T206_D009_Id, T206_Id, 0, T206_D169_Id) as saldo', 'Saldo', array('colunaCasasDecimais' => '2'))
            ->coluna('T206_Descricao_Defeito', 'Defeito')
            ->coluna('D169_Descricao_Tipo_Produto', 'Tipo')
            ->coluna('D169_Sigla_Tipo_Produto', 'Sigla')
            ->coluna('C007_Nome', 'Solicitante')
            ->filtro('D001_Codigo_Produto', 'Cód. Produto', 'texto', true)
            ->filtro('D001_Descricao_Produto', 'Descrição Produto')
            ->filtro('T206_Data', 'Data', 'data')
            ->filtro('T206_Descricao_Defeito', 'Defeito')
            ->juntar('LEFT JOIN D169 ON D169_Id = T206_D169_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T206_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN C007 ON C007_Id = T206_C007_Id')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->agrupar('T206_Id')
            ->ordenar('T206_Data DESC')
            ->definicao();
    }
}
