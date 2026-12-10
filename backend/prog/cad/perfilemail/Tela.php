<?php

namespace Fx\Prog\Cad\Perfilemail;

use Fx\Framework\Tela\Base;

/**
 * Perfil Email (D202), a aba da janela Usuários/Perfis (tab.php:27): o e-mail (C044) que cada perfil
 * ou usuário usa. Gerada por ferramentas/tela a partir de prog/cad/cad030 (grid.php: cad030PerfilEmail; form.php: cad030PerfilEmailForm).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Usuários/Perfis [84].
        return 84;
    }

    public function titulo(): string
    {
        return 'Perfil Email';
    }

    public function tituloEditar(): string
    {
        return 'Perfil de Email';
    }

    /** O gExcluirLinha da lista (grid.php:887). */
    public function exclui(): bool
    {
        return true;
    }
}
