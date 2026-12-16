<?php

namespace Fx\Prog\Est\Ordemparcelas;

use Fx\Framework\Tela\Base;

/** As parcelas da OC (est016GridPagamento), só leitura: gerar é o comando da ficha da ordem. */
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
}
