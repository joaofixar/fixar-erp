<?php

namespace Fx\Prog\Rel\Movimentacao;

use Fx\Framework\Tela\Base;

/** Relatório Movimentação sintética (prog/rel/est/grid.php:271, C029 198). Só leitura. O menu ainda abre os Relatórios do Hardness. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:58.
        return 198;
    }

    public function nome(): string
    {
        return 'Movimentação sintética';
    }

    public function titulo(): string
    {
        return 'Movimentação sintética';
    }

    public function inclui(): bool
    {
        return false;
    }
}
