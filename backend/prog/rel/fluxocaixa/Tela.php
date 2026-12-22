<?php

namespace Fx\Prog\Rel\Fluxocaixa;

use Fx\Framework\Tela\Base;

/**
 * Relatório Fluxo de Caixa (prog/rel/fin/grid.php:647, C029 149). Só leitura. O menu ainda abre os
 * Relatórios do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:60.
        return 149;
    }

    public function titulo(): string
    {
        return 'Fluxo de Caixa';
    }

    public function inclui(): bool
    {
        return false;
    }
}
