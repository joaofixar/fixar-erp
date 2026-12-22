<?php

namespace Fx\Prog\Est\Balanco;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Balanço cíclico (est003GridBalancoCiclico, src/hardness3/prog/est/est003/grid.php:1165).
 * A quantidade e a marca gravam na locação (T066).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 110;
    }

    public function nome(): string
    {
        return 'Balanço';
    }

    public function titulo(): string
    {
        return 'Balanço';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }
}
