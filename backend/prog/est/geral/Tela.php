<?php

namespace Fx\Prog\Est\Geral;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Consulta do pedido em qualquer status (est002GridGeral, src/hardness3/prog/est/est002/grid.php:2408).
 * A permissão é a da expedição: a aba mora dentro dela.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 20;
    }

    public function nome(): string
    {
        return 'Geral';
    }

    public function titulo(): string
    {
        return 'Pedido';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }
}
