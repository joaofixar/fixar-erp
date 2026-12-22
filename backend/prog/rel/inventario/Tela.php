<?php

namespace Fx\Prog\Rel\Inventario;

use Fx\Framework\Tela\Base;

/** Relatório Inventário (prog/rel/est/grid.php:5, C029 153). Só leitura. O menu ainda abre os Relatórios do Hardness. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:57.
        return 153;
    }

    public function nome(): string
    {
        return 'Inventário';
    }

    public function titulo(): string
    {
        return 'Inventário';
    }

    public function inclui(): bool
    {
        return false;
    }
}
