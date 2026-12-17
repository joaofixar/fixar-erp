<?php

namespace Fx\Prog\Est\Divergenciasestoque;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/** Divergência de estoque (est001GridDivergenciasEstoque, src/hardness3/prog/est/est001/grid.php:9). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // est003/tab.php:78, a C029 19.
        return 19;
    }

    public function nome(): string
    {
        return 'D.E.';
    }

    public function titulo(): string
    {
        return 'Divergência de estoque';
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
