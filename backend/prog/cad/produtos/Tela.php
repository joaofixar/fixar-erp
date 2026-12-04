<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Tela\Base;

/**
 * Produtos (D001). Gerada por ferramentas/tela a partir de prog/cad/cad002 (grid.php: lista; form.php: form2Comum).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Produtos [5].
        return 5;
    }

    public function titulo(): string
    {
        return 'Produtos';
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
