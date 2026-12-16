<?php

declare(strict_types=1);

namespace Fx\Dominio\Vendas;

/** O e-mail do orçamento ao cliente (T003/T004). */
final class EmailDoOrcamento extends EmailDeVenda
{
    public function chave(): string
    {
        return 'orcamento';
    }

    protected function tabela(): string
    {
        return 'T003';
    }

    protected function tabelaDosItens(): string
    {
        return 'T004';
    }

    protected function codigo(): string
    {
        return 'VEN';
    }

    protected function nome(): string
    {
        return 'Orçamento';
    }
}
