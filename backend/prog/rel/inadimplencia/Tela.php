<?php

namespace Fx\Prog\Rel\Inadimplencia;

use Fx\Framework\Tela\Base;

/**
 * Relatório Inadimplência (prog/rel/fin/grid.php:1306, C029 162). Só leitura.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:62.
        return 162;
    }

    public function titulo(): string
    {
        return 'Inadimplência';
    }

    public function inclui(): bool
    {
        return false;
    }
}
