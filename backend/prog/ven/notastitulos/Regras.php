<?php

namespace Fx\Prog\Ven\Notastitulos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Ven\Notas\Regras as DaNota;

/** Na ficha da nota nada se inclui nem se altera. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DaNota::SO_CONSULTA;
    }
}
