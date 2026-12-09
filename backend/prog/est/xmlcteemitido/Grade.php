<?php

namespace Fx\Prog\Est\Xmlcteemitido;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Xmlcte\Grade as Recebidos;

/** A mesma lista dos recebidos, com os conhecimentos de saída. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return (new Recebidos(true))->definicao($contexto);
    }
}
