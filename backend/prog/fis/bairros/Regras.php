<?php

namespace Fx\Prog\Fis\Bairros;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const SEM_CIDADE = 'O bairro se grava na ficha da cidade.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return (string) ($pedido->campos['D139_D020_Id'] ?? '') === '' ? self::SEM_CIDADE : null;
    }
}
