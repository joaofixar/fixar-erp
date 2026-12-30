<?php

namespace Fx\Prog\Est\Cotacaoparcelas;

use Fx\Framework\Tela\Base;

/** As parcelas da cotação (est015GridPagamentos): gerar e adicionar são comandos da ficha da cotação. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Parcelas';
    }

    public function titulo(): string
    {
        return 'Parcela da cotação';
    }

    /** A parcela nasce nos comandos Gerar e Adicionar da ficha. */
    public function inclui(): bool
    {
        return false;
    }
}
