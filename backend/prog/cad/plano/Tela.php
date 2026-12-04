<?php

namespace Fx\Prog\Cad\Plano;

use Fx\Framework\Tela\Base;

/**
 * Plano de Contas (D014). Gerada por ferramentas/tela a partir de prog/cad/cad034 (grid.php: cad034GridPlanoDeContas; form.php: cad034FormPlanoDeContas).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Plano de Contas [12].
        return 12;
    }

    public function titulo(): string
    {
        return 'Plano de Contas';
    }

    public function desenho(): string
    {
        return 'react';
    }

    public function edicao(): string
    {
        return 'ficha';
    }
}
