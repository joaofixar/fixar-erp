<?php

namespace Fx\Prog\Cad\Empresasinativas;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Cad\Empresas\Grade as Empresas;

/** As empresas inativas, legado cad031GridEmpresasInativas (prog/cad/cad031/grid.php:134-245). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Empresas::base('N')->definicao();
    }
}
