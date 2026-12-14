<?php

namespace Fx\Prog\Ven\Analiseorcamento;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Ven\Crm\Analise;

/** A análise não inclui orçamento; Aprovar e Negar só valem para o que está na fila da sessão. */
final class Regras extends Base
{
    public const NAO_INCLUI = 'O orçamento nasce em Orçamentos e pedidos.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::NAO_INCLUI;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Analise::pertence($contexto, Analise::ORCAMENTO, $id);
    }
}
