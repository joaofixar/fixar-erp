<?php

declare(strict_types=1);

namespace Fx\Dominio\Vendas;

/** O e-mail do pedido ao cliente (T005/T006). */
final class EmailDoPedido extends EmailDeVenda
{
    public function chave(): string
    {
        return 'pedido';
    }

    protected function tabela(): string
    {
        return 'T005';
    }

    protected function tabelaDosItens(): string
    {
        return 'T006';
    }

    protected function codigo(): string
    {
        return 'PED';
    }

    protected function nome(): string
    {
        return 'Pedido';
    }
}
