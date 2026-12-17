<?php

namespace Fx\Prog\Est\Pagar;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela só lê. */
final class Regras extends Base
{
    public const RECUSA = 'O título a pagar ainda se lança e se baixa pelo Hardness (Financeiro > Contas a Pagar).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
