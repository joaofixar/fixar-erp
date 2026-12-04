<?php

namespace Fx\Prog\Cad\Funcionarios;

use Fx\Framework\Tela\Base;

/**
 * Funcionários (D109). Gerada por ferramentas/tela a partir de prog/cad/cad010 (grid.php: cad010grid01; form.php: cad010form01).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Funcionários [10].
        return 10;
    }

    public function titulo(): string
    {
        return 'Funcionários';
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
