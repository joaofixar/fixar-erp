<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela ainda só lê: a OC nasce da cotação e se edita no Hardness. */
final class Regras extends Base
{
    public const RECUSA = 'A ordem de compra ainda se gera e se edita pelo Hardness (Estoque > S.R.M., aba Ordem Compra).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
