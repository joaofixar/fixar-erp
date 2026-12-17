<?php

namespace Fx\Prog\Est\Produtosdasordensdofornecedor;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Ordens\Regras as DasOrdens;

/** Só leitura, como as ordens de compra. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DasOrdens::RECUSA;
    }
}
