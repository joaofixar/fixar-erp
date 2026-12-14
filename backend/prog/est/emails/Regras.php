<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela só lê. */
final class Regras extends Base
{
    public const RECUSA = 'O e-mail ainda se envia, se exclui e se marca pelo Hardness (Estoque > S.R.M., aba Email).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
