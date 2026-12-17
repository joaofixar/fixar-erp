<?php

namespace Fx\Prog\Est\Cotacaoemergencia;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Comprasestoque\Regras as DasCompras;

/** Só leitura, como as compras de estoque. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DasCompras::RECUSA;
    }
}
