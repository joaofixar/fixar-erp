<?php

namespace Fx\Prog\Ven\Analisepedido;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Ven\Crm\Analise;

/** A análise não inclui pedido; Aprovar e Negar só valem para o que está na fila da sessão. */
final class Regras extends Base
{
    public const NAO_INCLUI = 'O pedido nasce em Orçamentos e pedidos.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::NAO_INCLUI;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Analise::pertence($contexto, Analise::PEDIDO, $id);
    }
}
