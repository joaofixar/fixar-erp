<?php

namespace Fx\Prog\Cad\Usuarioempresas;

use Fx\Framework\Tela\Base;

/**
 * A aba Perfil da ficha do usuário (cad030TabCadastroUsuario, tab.php:57): as empresas e o perfil
 * em cada uma. Lista filha de cad/usuarios e cad/usuariosinativos; exclui como o gExcluirLinha.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 84;
    }

    public function titulo(): string
    {
        return 'Empresa e perfil';
    }

    public function exclui(): bool
    {
        return true;
    }
}
