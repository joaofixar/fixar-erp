<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Framework\Tela\Base;

/**
 * Usuários ativos (C007), legado cad030 (grid.php: cad030GridUsuarios; form.php:
 * cad030FormCadastroUsuario e cad030FormParametrosUsuario). Exclui como o gExcluirLinha do legado,
 * pela conferência de referências do framework. O botão Recriar Senha Banco (só da 63) e a aba
 * Integração não vêm. A aba Perfil é a lista filha cad/usuarioempresas.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Usuários/Perfis [84].
        return 84;
    }

    public function titulo(): string
    {
        return 'Usuários';
    }

    public function tituloEditar(): string
    {
        return 'Usuário';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function exclui(): bool
    {
        return true;
    }

    /** A aba Perfil (tab.php:57): as empresas e o perfil em cada uma (C019). */
    public function filhas(): array
    {
        return array('empresas' => array('rotulo' => 'Perfil', 'tela' => 'cad/usuarioempresas', 'coluna' => 'C019_C007_Id'));
    }
}
