<?php

namespace Fx\Prog\Cad\Usuariosinativos;

use Fx\Framework\Tela\Base;

/** Usuários inativos (C007_Ativo = N), legado cad030GridUsuariosInativos: a mesma ficha dos ativos. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 84;
    }

    public function titulo(): string
    {
        return 'Usuários Inativos';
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
