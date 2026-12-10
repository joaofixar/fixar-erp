<?php

namespace Fx\Prog\Cad\Ipacesso;

use Fx\Prog\Cad\Usuarios\Tela as Usuarios;

/**
 * IP Acesso, a aba da janela Usuários/Perfis (tab.php:26): os usuários ativos com a faixa de IP
 * editável na lista. A ficha é a dos usuários; o legado não exclui por esta aba.
 */
final class Tela extends Usuarios
{
    public function titulo(): string
    {
        return 'IP Acesso';
    }

    public function exclui(): bool
    {
        return false;
    }
}
