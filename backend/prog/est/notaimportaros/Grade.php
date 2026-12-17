<?php

namespace Fx\Prog\Est\Notaimportaros;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est004GridImportarOS (grid.php:2427-2461). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T129')
            ->juntar('LEFT JOIN T128 ON T128_Id = T129_T128_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T129_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->onde('T128_C004_Id = ' . $contexto->empresa)
            ->onde("T129_Flag_Cancelada != 'S'")
            ->onde('IFNULL(T129_Quantidade_Pendente_3(T129_Id),0) > 0')
            ->onde('T128_Data_Emissao >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)')
            ->onde("T128_Flag_Estoque_Processado = 'S'")
            ->ordenar('T128_Id, T129_Descricao_Produto')
            ->coluna('T129_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T128_Id', 'O.S.')
            ->coluna('T129_Quantidade_Pendente_3(T129_Id) as Saldo', 'Quant Pend')
            ->coluna('T129_Quantidade_Recebida', 'Recebido')
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('T129_Descricao_Produto', 'Descrição')
            ->definicao();
    }
}
