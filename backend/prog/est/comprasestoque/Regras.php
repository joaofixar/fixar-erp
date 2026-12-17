<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela só lê. */
final class Regras extends Base
{
    public const RECUSA = 'A ficha só consulta. Marcar, calcular e gerar são comandos da lista.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
