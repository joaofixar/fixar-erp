<?php

namespace Fx\Prog\Est\Conhecimentosdofornecedor;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Conhecimentos\Regras as DosConhecimentos;

/** Só leitura, como os conhecimentos. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DosConhecimentos::RECUSA;
    }
}
