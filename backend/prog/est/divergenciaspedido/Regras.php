<?php

namespace Fx\Prog\Est\Divergenciaspedido;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** O item divergente é o da empresa da sessão. */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        return Acoes::item($contexto, $id) !== null;
    }
}
