<?php

namespace Fx\Prog\Cad\Fornecedores;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\D024\Ficha;
use Fx\Prog\Cad\D024\Papel;

final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Ficha::definicao($contexto, Papel::fornecedor());
    }
}
