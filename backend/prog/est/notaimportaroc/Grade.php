<?php

namespace Fx\Prog\Est\Notaimportaroc;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est004GridImportarOC (grid.php:1054-1091). A quantidade recebida entra pelo comando alterar. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T225')
            ->juntar('LEFT JOIN T224 ON T224_Id = T225_T224_Id')
            ->juntar('LEFT JOIN D009 ON D009_Id = T225_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN T225A ON T225A_T225_Id = T225_Id')
            ->juntar('LEFT JOIN T014 ON T014_T225_Id = T225_Id')
            ->onde('T224_C004_Id = ' . $contexto->empresa)
            ->onde("T225_Flag_Cancelada != 'S'")
            ->onde('IFNULL(T225_Quantidade_Pendente_3(T225_Id),0) > 0')
            ->onde('T224_Data_Emissao >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)')
            ->onde("(T014_T225_Id IS NULL OR T014_T225_Id = '')")
            ->ordenar('T224_Id, T225_Descricao_Produto')
            ->coluna('T225_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T224_Id', 'O.C.')
            ->coluna('T225_Quantidade', 'Quantidade')
            ->coluna('T225_Quantidade_Pendente_3(T225_Id) as Saldo', 'Quant Pend')
            ->coluna('T225A_Quantidade_Recebida', 'Recebido')
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('T225_Descricao_Produto', 'Descrição')
            ->definicao();
    }
}
