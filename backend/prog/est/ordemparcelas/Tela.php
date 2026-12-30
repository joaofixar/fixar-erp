<?php

namespace Fx\Prog\Est\Ordemparcelas;

use Fx\Framework\Tela\Base;

/** As parcelas da OC (est016GridPagamento): gerar e adicionar são comandos da ficha da ordem. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Parcelas';
    }

    public function titulo(): string
    {
        return 'Parcela da ordem de compra';
    }

    /** A parcela nasce nos comandos Gerar e Adicionar da ficha. */
    public function inclui(): bool
    {
        return false;
    }
}
