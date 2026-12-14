<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela ainda só lê: incluir e editar a cotação seguem no Hardness. */
final class Regras extends Base
{
    public const RECUSA = 'A cotação ainda se inclui pelo Hardness (Estoque > S.R.M., aba Cotação Compra).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
