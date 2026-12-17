<?php

namespace Fx\Prog\Est\Coletados;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est002/grid.php:4174-4290. A chave da linha é a nota: é nela que o XML grava. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        $tipo = "CASE T005_Flag_ACP WHEN '1' THEN 'NOTA FISCAL' WHEN '3' THEN 'ACP' WHEN '5' THEN 'NOTA D1'"
            . " WHEN '2' THEN 'NÃO FATURAR' WHEN '6' THEN 'NF-e' WHEN '7' THEN 'NFS-e' WHEN '4' THEN 'CUPOM FISCAL'"
            . " ELSE 'FALTA' END";
        $coleta = "(SELECT T178_Data FROM T178 WHERE T178_T005_Id = T005_Id AND T178_Descricao = 'Coletado' ORDER BY T178_Id DESC LIMIT 1)";
        $quem = "(SELECT C007_Primeiro_Nome FROM T178 LEFT JOIN C007 ON C007_Id = T178_C007_Id"
            . " WHERE T178_T005_Id = T005_Id AND T178_Descricao = 'Coletado' ORDER BY T178_Id DESC LIMIT 1)";
        return Construtor::de('T005')
            ->coluna('T005_Id', 'Pedido')
            ->coluna('D024_Nome_Empresa', 'Cliente')
            ->coluna('T005_Data_Emissao', 'Emissão')
            ->coluna('T005_Data_Saida', 'Saída')
            ->coluna('T005_Data_Entrega', 'Prazo entrega')
            ->coluna($quem, 'Coletou')
            ->coluna($coleta, 'Coleta')
            ->coluna($tipo, 'Tipo')
            ->coluna('T007_Numero_Nota_Fiscal', 'NF')
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->coluna('D006_Codigo_CFOP', 'CFOP')
            ->coluna('T005_Estoque_BOX', 'Box')
            ->coluna('T005_T275_Id', 'Romaneio')
            ->coluna('T007_Flag_Enviar_XML_Transportadora', 'XML', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            ->coluna('T007_Id', 'Nota', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->juntar("LEFT JOIN T007 ON T007_T005_Id = T005_Id AND T007_Flag_Cancelada != 'S' AND T007_Protocolo_Inutilizacao IS NULL")
            ->juntar('LEFT JOIN D024 ON D024_Id = T005_D024_Id')
            ->juntar('LEFT JOIN D022 ON D022_Id = T007_D022_Id')
            ->juntar('LEFT JOIN D006 ON D006_Id = T005_D006_Id')
            ->onde("T005_C004_Id = " . $contexto->empresa . " AND T005_Flag_Status = '5'")
            ->ordenar('T005_Id')
            ->definicao();
    }
}
