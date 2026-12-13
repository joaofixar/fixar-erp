<?php

namespace Fx\Prog\Est\Expedicao;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A expedição não inclui nem altera o pedido pelo formulário: o pedido nasce no C.R.M. e anda
 * pelos comandos. Só abre pedido da empresa da sessão.
 */
final class Regras extends Base
{
    public const SO_CONSULTA = 'A expedição não inclui nem altera o pedido; use os comandos da etapa.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::SO_CONSULTA;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Acoes::pedido($contexto, $id) !== null;
    }
}
