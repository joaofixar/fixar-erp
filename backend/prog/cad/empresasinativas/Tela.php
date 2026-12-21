<?php

namespace Fx\Prog\Cad\Empresasinativas;

use Fx\Prog\Cad\Empresas\Tela as Empresas;

/** Empresas inativas (C004_Flag_Ativo = N): a aba Inativas do cad031TabEmpresas, com a mesma ficha. */
final class Tela extends Empresas
{
    public function titulo(): string
    {
        return 'Empresas Inativas';
    }

    /** É uma aba do contêiner das empresas, não outro contêiner. */
    public function abasDaLista(): array
    {
        return array();
    }
}
