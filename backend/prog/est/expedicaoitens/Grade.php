<?php

namespace Fx\Prog\Est\Expedicaoitens;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os itens do pedido na ordem de quem separa: o local (D004) primeiro, como o imprimirPedido.php
 * do est002 (linhas 70-108). Separado é o T006_Quantidade_Separacao que a separação grava.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T006')
            ->juntar('left join D009 on D009_Id=T006_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D037 on D037_Id=T006_D037_Id')
            ->onde('(T006_T006_Id IS NULL OR T006_T006_Id <= 0)')
            ->ordenar('T006_Item, T006_Id')
            ->coluna('T006_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T006_Item', 'It', array('tipo' => 'numero', 'estreita' => true))
            ->coluna(self::local() . ' as Local', 'Local', array('estreita' => true))
            ->coluna('T006_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('T006_Descricao_Produto', 'Produto', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca', array('estreita' => true))
            ->coluna('D037_Unidade', 'Un', array('estreita' => true))
            ->coluna("FORMAT(T006_Quantidade, 2, 'de_DE') as Quantidade", 'Qtde', array('tipo' => 'numero', 'estreita' => true))
            ->coluna("FORMAT(IFNULL(T006_Quantidade_Separacao, 0), 2, 'de_DE') as Separado", 'Separado', array('tipo' => 'numero', 'estreita' => true))
            ->coluna("FORMAT(IFNULL(T006_Quantidade_Estoque, 0), 2, 'de_DE') as Reserva", 'Reserva', array('tipo' => 'numero', 'estreita' => true))
            ->definicao();
    }

    /** Os locais do produto (T066 → D004), numa subconsulta para a grade não agrupar. */
    public static function local(): string
    {
        return "(SELECT GROUP_CONCAT(DISTINCT D004_Local SEPARATOR ', ') FROM T066 LEFT JOIN D004 ON D004_Id = T066_D004_Id WHERE T066_D009_Id = T006_D009_Id)";
    }
}
