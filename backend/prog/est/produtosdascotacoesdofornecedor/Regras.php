<?php

namespace Fx\Prog\Est\Produtosdascotacoesdofornecedor;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Cotacoes\Regras as DasCotacoes;

/** Só leitura, como as cotações. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DasCotacoes::RECUSA;
    }
}
