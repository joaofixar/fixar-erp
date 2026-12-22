<?php

namespace Fx\Prog\Est\Notaparcelas;

use Fx\Framework\Tela\Base;

/** As parcelas da nota (T154). Gerar é o comando da ficha; aqui se edita prazo, vencimento e valor. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Parcelas';
    }

    public function titulo(): string
    {
        return 'Parcela da nota fiscal recebida';
    }

    /** As parcelas nascem no comando Gerar parcelas. */
    public function inclui(): bool
    {
        return false;
    }
}
