<?php

namespace Fx\Prog\Cad\Avisosinativos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Avisos\Grade as Avisos;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Avisos::base('N')->definicao();
    }
}
