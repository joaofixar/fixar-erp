<?php

namespace Fx\Prog\Cad\Perfilacoes;

use Fx\Framework\Tela\Base;

/** Acessos: Ações, na ficha do perfil (tab.php:38). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 84;
    }

    public function titulo(): string
    {
        return 'Acessos: Ações';
    }
}
