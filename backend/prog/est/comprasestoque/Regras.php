<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela só lê. */
final class Regras extends Base
{
    public const RECUSA = 'A compra de estoque ainda se marca, se edita e gera cotação pelo Hardness (Estoque > S.R.M., aba Compras Estoque/Emergência).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
