<?php

namespace Fx\Prog\Rel\Inventario;

use Fx\Prog\Rel\Relatorio;

/** Relatório Inventário (prog/rel/est/grid.php:5, C029 153). Só leitura. */
final class Tela extends Relatorio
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
