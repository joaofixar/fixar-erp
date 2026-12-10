<?php

namespace Fx\Prog\Cad\Usuariosinativos;

use Fx\Prog\Cad\Usuarios\Tela as Usuarios;

/**
 * Usuários inativos (C007_Ativo = N), legado cad030GridUsuariosInativos: a mesma ficha, a aba
 * Perfil e o Alterar senha dos ativos. A Grade e as Regras são as desta pasta.
 */
final class Tela extends Usuarios
{
    public function titulo(): string
    {
        return 'Usuários Inativos';
    }

    /** É uma aba do contêiner dos usuários, não outro contêiner. */
    public function abasDaLista(): array
    {
        return array();
    }
}
