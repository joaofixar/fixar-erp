<?php

namespace Fx\Prog\Est\Emailsdofornecedor;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Est\Emails\Regras as DosEmails;

/** Só leitura, como o e-mail do S.R.M. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DosEmails::RECUSA;
    }
}
