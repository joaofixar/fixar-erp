<?php

namespace Fx\Prog\Cad\Avisosinativos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Avisos\Formulario as Avisos;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return (new Avisos())->definicao($contexto);
    }
}
