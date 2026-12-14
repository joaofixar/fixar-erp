<?php

namespace Fx\Prog\Est\Expedicao;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O pedido na ficha da expedição, só para consulta: o cabeçalho do est002FormFaturamentoPedido
 * (src/hardness3/prog/est/est002/form.php:284-383) com o que a conferência grava. Cliente,
 * vendedor e transportadora ficam no cabeçalho da ficha (Tela::cabecalho): quem expede pode não
 * ter a permissão de abrir a lista de clientes que a lupa pediria.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T005', 'T005_Id')
            ->secao('Pedido', true)
            ->data('T005_Data_Emissao', 'Emissão')
            ->texto('T005_Ordem_Compra', 'Ordem de compra', array('largura' => 3))
            ->texto('T005_Nome_Status', 'Status', array('largura' => 3))
            ->texto('T005_Prazo_Entrega', 'Prazo de entrega', array('largura' => 3))
            ->areaDeTexto('T005_Observacao', 'Observação')
            ->secao('Volumes', true)
            ->texto('T005_Quantidade_Volumes', 'Volumes', array('largura' => 3))
            ->texto('T005_Especie', 'Espécie', array('largura' => 3))
            ->valor('T005_Peso_Bruto', 'Peso bruto', 3)
            ->valor('T005_Peso_Liquido', 'Peso líquido', 3)
            ->definicao();
    }
}
