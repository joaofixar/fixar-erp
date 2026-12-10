<?php

namespace Fx\Prog\Cad\Usuariosinativos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Usuarios\Formulario as Usuarios;

/** A mesma ficha dos ativos (o legado abre cad030contentCadastroUsuario nas duas listas). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return (new Usuarios())->definicao($contexto);
    }
}
