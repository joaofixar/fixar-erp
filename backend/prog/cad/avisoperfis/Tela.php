<?php

namespace Fx\Prog\Cad\Avisoperfis;

use Fx\Framework\Tela\Base;

/** Quem vê o aviso (C036): lista filha de cad/avisos, legado cad031GridAvisosPerfil (grid.php:357-465). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 57;
    }

    public function titulo(): string
    {
        return 'Perfil do aviso';
    }

    public function exclui(): bool
    {
        return true;
    }
}
