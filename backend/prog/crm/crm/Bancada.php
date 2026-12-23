<?php

namespace Fx\Prog\Crm\Crm;

use Fx\Framework\Contexto;

/**
 * As abas da bancada geral (crm001TabGeral, tab.php:39-127). Ticket 01: Orçamentos [130]
 * e Pedidos [131]. Ticket 02: Clientes [121]. Ticket 03: Catálogo [128], Resumo e Tabela Preço.
 */
final class Bancada
{
    /**
     * @return array{abas: list<array{id: string, rotulo: string, rota: string}>, recentes: list<array{id: string, rotulo: string}>}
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
        // tab.php:60-62: Catálogo com a C029 128.
        if ($contexto->pode(128)) {
            $abas[] = array('id' => 'catalogo', 'rotulo' => 'Catálogo', 'rota' => '/fx/crm/catalogo/');
        }
        // tab.php:75-77: Clientes com a C029 121.
        if ($contexto->pode(121)) {
            $abas[] = array('id' => 'clientes', 'rotulo' => 'Clientes', 'rota' => '/fx/crm/clientes/');
        }
        // tab.php:113: Resumo aparece sempre.
        $abas[] = array('id' => 'resumo', 'rotulo' => 'Resumo', 'rota' => '');
        // tab.php:120-122: Tabela Preço com 130, 131 ou 200.
        if ($contexto->pode(130) || $contexto->pode(131) || $contexto->pode(200)) {
            $abas[] = array('id' => 'precos', 'rotulo' => 'Tabela Preço', 'rota' => '/fx/crm/precos/');
        }
        return array('abas' => $abas, 'recentes' => $contexto->pode(121) ? Recentes::lista($contexto) : array());
    }
}
