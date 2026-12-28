<?php

namespace Fx\Prog\Est\Pagar;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela só lê. */
final class Regras extends Base
{
    public const RECUSA = 'Aqui o título só se consulta: lance, baixe e estorne em Financeiro > Contas a Pagar (nova).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
