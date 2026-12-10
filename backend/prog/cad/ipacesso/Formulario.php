<?php

namespace Fx\Prog\Cad\Ipacesso;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Usuarios\Formulario as Usuarios;

/** O clique na linha abre a ficha do usuário, como no legado (grid.php:236-245); a célula grava por ela. */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return (new Usuarios())->definicao($contexto);
    }
}
