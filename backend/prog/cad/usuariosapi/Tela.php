<?php

namespace Fx\Prog\Cad\Usuariosapi;

use Fx\Framework\Tela\Base;

/**
 * Usuários API (D178), a aba da janela Usuários/Perfis que só aparece com a C029 248 (tab.php:31-33).
 * Gerada por ferramentas/tela a partir de prog/cad/cad030 (grid.php: cad030GridUsuariosApi; form.php: cad030FormUsuariosApi).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // tab.php:31: a aba só existe para quem tem a C029 248.
        return 248;
    }

    public function titulo(): string
    {
        return 'Usuários API';
    }

    public function tituloEditar(): string
    {
        return 'Usuário API';
    }
}
