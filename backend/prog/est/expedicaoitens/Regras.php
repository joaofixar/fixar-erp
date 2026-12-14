<?php

namespace Fx\Prog\Est\Expedicaoitens;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Expedicao\Regras as DoPedido;

/** Os itens não se incluem nem se alteram na expedição. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DoPedido::SO_CONSULTA;
    }
}
