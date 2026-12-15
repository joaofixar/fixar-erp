<?php

namespace Fx\Prog\Fin\Limites;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O cliente se cadastra em Clientes; aqui só muda o limite, pelo comando. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return 'O cliente se cadastra em Clientes; aqui o limite muda pelo comando Alterar limite.';
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Limites::cliente($contexto, $id) !== null;
    }
}
