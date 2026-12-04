<?php

namespace Fx\Prog\Cad\Bancos;

use Fx\Framework\Tela\Base;

/**
 * Bancos/Caixas (D007). Gerada por ferramentas/tela a partir de prog/cad/cad014 (grid.php: cad014GridPrincipal; form.php: cad014FormPrincipal).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Bancos/Caixas [8].
        return 8;
    }

    public function titulo(): string
    {
        return 'Bancos/Caixas';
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
