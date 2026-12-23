<?php

namespace Fx\Prog\Crm\Crm;

use Fx\Framework\Contexto;

/**
 * As abas da bancada geral (crm001TabGeral, tab.php:39-127). Ticket 01: Orçamentos [130]
 * e Pedidos [131]. As demais entram nos tickets seguintes.
 */
final class Bancada
{
    /**
     * @return array{abas: list<array{id: string, rotulo: string, rota: string}>}
     */
    public static function abas(Contexto $contexto): array
    {
        $abas = array();
        // tab.php:52-54: Orçamentos com a C029 130.
        if ($contexto->pode(130)) {
            $abas[] = array('id' => 'orcamentos', 'rotulo' => 'Orçamentos', 'rota' => '/fx/crm/orcamentos/');
        }
        // tab.php:56-58: Pedidos com a C029 131.
        if ($contexto->pode(131)) {
            $abas[] = array('id' => 'pedidos', 'rotulo' => 'Pedidos', 'rota' => '/fx/crm/pedidos/');
        }
        return array('abas' => $abas);
    }
}
