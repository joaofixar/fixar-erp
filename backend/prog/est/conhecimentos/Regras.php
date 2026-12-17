<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela ainda só lê: incluir e editar o conhecimento seguem no Hardness. */
final class Regras extends Base
{
    public const RECUSA = 'O conhecimento ainda se inclui pelo Hardness (Estoque > Conhecimentos).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
