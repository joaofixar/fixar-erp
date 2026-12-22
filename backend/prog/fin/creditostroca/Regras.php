<?php

namespace Fx\Prog\Fin\Creditostroca;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O crédito troca sai dos títulos; aqui só se consulta e recalcula. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return 'O crédito troca sai dos títulos a receber e a pagar; aqui só se consulta e recalcula.';
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Creditos::cliente($contexto, $id) !== null;
    }
}
