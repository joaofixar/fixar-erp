<?php

namespace Fx\Prog\Est\Geral;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est002/grid.php:2408-2461, sem recortar o status: a consulta é de qualquer etapa. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        $tipos = '(SELECT GROUP_CONCAT(DISTINCT C008_Tipo) FROM T006 LEFT JOIN D009 ON D009_Id = T006_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN C008 ON C008_Id = D001_C008_Id WHERE T006_T005_Id = T005_Id)';
        $nota = "(SELECT GROUP_CONCAT(T007_Numero_Nota_Fiscal) FROM T007 WHERE T007_T005_Id = T005_Id AND T007_Flag_Cancelada != 'S')";
        return Construtor::de('T005')
            ->coluna('T005_Data_Emissao', 'Emissão')
            ->coluna('T005_Data_Saida', 'Saída')
            ->coluna('T005_Id', 'Pedido', array('chavePrimaria' => true))
            ->coluna('D024_Nome_Empresa', 'Cliente')
            ->coluna('T005_Observacao_1', 'Observação')
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->coluna($tipos, 'Tipos')
            ->coluna('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->coluna('T005_Status_Pedido(T005_Flag_Status, 1)', 'Status')
            ->coluna($nota, 'NF')
            ->coluna('Separou.C007_Primeiro_Nome', 'Quem separou')
            ->coluna('T005_Flag_Coleta', 'Coleta', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            ->juntar('LEFT JOIN D024 ON D024_Id = T005_D024_Id')
            ->juntar('LEFT JOIN D022 ON D022_Id = T005_D022_Id')
            ->juntar('LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T005_C007_Id_Vendedor_Interno')
            ->juntar('LEFT JOIN C007 AS Separou ON Separou.C007_Id = T005_Usuario_Pecas')
            ->onde('T005_C004_Id = ' . $contexto->empresa)
            ->ordenar('T005_Id')
            ->definicao();
    }
}
