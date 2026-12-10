<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Framework\Tela\Base;

/**
 * Usuários ativos (C007), legado cad030 (grid.php: cad030GridUsuarios; form.php:
 * cad030FormCadastroUsuario e cad030FormParametrosUsuario). Exclui como o gExcluirLinha do legado,
 * pela conferência de referências do framework. Os botões Recriar Senha Banco (só da 63) e as abas
 * Perfil e Integração não vêm aqui: as empresas e perfis são o ticket 10.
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
}
