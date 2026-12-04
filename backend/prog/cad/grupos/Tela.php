<?php

namespace Fx\Prog\Cad\Grupos;

use Fx\Framework\Tela\Base;

/**
 * Cliente - Grupos (D046). Gerada por ferramentas/tela a partir de prog/cad/cad063 (grid.php: cad063GridCadastroClienteGrupo; form.php: cad063FormCadastroClienteGrupo).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Cliente - Grupos [240].
        return 240;
    }

    public function titulo(): string
    {
        return 'Cliente - Grupos';
    }

    public function desenho(): string
    {
        return 'react';
    }
}
