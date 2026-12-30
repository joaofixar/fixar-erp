<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela não grava pelo formulário: marcar e excluir são comandos (Marcacao). */
final class Regras extends Base
{
    public const RECUSA = 'O e-mail novo ainda se envia pelo Hardness (Estoque > S.R.M., aba Email).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
