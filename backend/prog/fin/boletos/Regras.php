<?php

namespace Fx\Prog\Fin\Boletos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O boleto nasce do título (Contas a Receber ou NF-e); aqui não se inclui nem se altera. */
final class Regras extends Base
{
    public const SO_COMANDOS = 'O boleto nasce do título, no Contas a Receber (Gerar boleto) ou na NF-e.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::SO_COMANDOS;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Comandos::boleto($contexto, $id) !== null;
    }
}
