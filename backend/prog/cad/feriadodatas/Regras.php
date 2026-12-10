<?php

namespace Fx\Prog\Cad\Feriadodatas;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** Aberta sozinha (sem a rota da tabela de feriado), a tela gravaria a data sem tabela. */
final class Regras extends Base
{
    public const SEM_FERIADO = 'A data se grava na ficha da tabela de feriado.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return (string) ($pedido->campos['D207_D206_Id'] ?? '') === '' ? self::SEM_FERIADO : null;
    }
}
