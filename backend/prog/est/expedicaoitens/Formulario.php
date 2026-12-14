<?php

namespace Fx\Prog\Est\Expedicaoitens;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O item aberto da lista filha, só para consulta. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T006', 'T006_Id')
            ->secao('Item', true)
            ->texto('T006_Codigo_Produto', 'Código', array('largura' => 3))
            ->texto('T006_Descricao_Produto', 'Produto', array('largura' => 9))
            ->valor('T006_Quantidade', 'Quantidade', 2)
            ->valor('T006_Quantidade_Separacao', 'Separado', 2)
            ->valor('T006_Quantidade_Estoque', 'Reserva', 2)
            ->definicao();
    }
}
