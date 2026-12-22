<?php

namespace Fx\Prog\Cad\Empresasinativas;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Empresas\Formulario as Empresas;

/** A mesma ficha das ativas (o legado abre cad031ContentCadastroEmpresas nas duas listas). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return (new Empresas())->definicao($contexto);
    }
}
