<?php

namespace Fx\Prog\Est\Conhecimentosdofornecedor;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A visão do fornecedor continua só consulta; a ficha mora em est/conhecimentos. */
final class Regras extends Base
{
    public const RECUSA = 'O conhecimento do fornecedor só se consulta.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
