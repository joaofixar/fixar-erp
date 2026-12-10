<?php

namespace Fx\Prog\Cad\Usuariosinativos;

use Fx\Prog\Cad\Usuarios\Regras as Usuarios;

/** O recorte dos inativos; o resto é o dos ativos. */
final class Regras extends Usuarios
{
    protected const ATIVO = 'N';
}
