<?php

namespace Fx\Prog\Est\Notasxml;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Notasrecebidas\Recebimentos;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Recebimentos::emails($contexto);
    }
}
