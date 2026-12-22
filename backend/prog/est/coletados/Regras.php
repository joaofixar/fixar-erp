<?php

namespace Fx\Prog\Est\Coletados;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A nota coletada é a da empresa da sessão, no status 5. A tela não inclui nota. */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        return Acoes::nota($contexto, $id) !== null;
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? 'O XML se marca na nota que já foi coletada.' : null;
    }
}
