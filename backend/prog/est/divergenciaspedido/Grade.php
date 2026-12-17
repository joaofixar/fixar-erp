<?php

namespace Fx\Prog\Est\Divergenciaspedido;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est003/grid.php:369-415, o ramo normal: item divergente, ainda não faturado, da empresa. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        $local = '(SELECT GROUP_CONCAT(DISTINCT D004_Local ORDER BY D004_Local SEPARATOR \', \') FROM T066'
            . ' LEFT JOIN D004 ON D004_Id = T066_D004_Id WHERE T066_D009_Id = D009_Id)';
        $tipo = "CASE (SELECT T185_Tipo_Divergencia FROM T185 WHERE T185_T006_Id = T006_Id AND T185_Tipo_Divergencia > 0"
            . " ORDER BY T185_Id DESC LIMIT 1) WHEN 1 THEN 'Locação não encontrada.' WHEN 2 THEN 'Quantidade insuficiente.'"
            . " WHEN 3 THEN 'Local não cadastrado.' ELSE '' END";
        return Construtor::de('T006')
            ->coluna('T006_Codigo_Produto', 'Código')
            ->coluna('T006_Descricao_Produto', 'Descrição')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D037_Unidade', 'Unidade')
            ->coluna('T006_Quantidade', 'Qtd. Pedido')
            ->coluna('T006_Quantidade_Separacao', 'Qtd. Separado')
            ->coluna('D009_Quantidade_Estoque', 'Estoque Atual')
            ->coluna($local, 'Local')
            ->coluna($tipo, 'Tipo')
            ->coluna('T006_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->juntar('LEFT JOIN D009 ON D009_Id = T006_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D082 ON D082_Id = D049_D082_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN D037 ON D037_Id = D001_D037_Id')
            ->juntar('LEFT JOIN T005 ON T005_Id = T006_T005_Id')
            ->onde("T006_Flag_Divergencia = 'S' AND T006_Flag_Status != '3' AND T006_C004_Id = " . $contexto->empresa
                . ' AND T006_Quantidade > IFNULL(T006_Quantidade_Separacao, 0)')
            ->ordenar('T006_T005_Id, T006_Codigo_Produto')
            ->definicao();
    }
}
