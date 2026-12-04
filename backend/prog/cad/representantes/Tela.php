<?php

namespace Fx\Prog\Cad\Representantes;

use Fx\Framework\Tela\Base;

/**
 * Representantes (D021). Gerada por ferramentas/tela a partir de prog/cad/cad003 (grid.php: cad003GridFRepresentantes; form.php: cad003CadastroRepresentantes).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Representantes [3].
        return 3;
    }

    public function titulo(): string
    {
        return 'Representantes';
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
