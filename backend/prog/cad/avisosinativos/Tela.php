<?php

namespace Fx\Prog\Cad\Avisosinativos;

use Fx\Prog\Cad\Avisos\Tela as Avisos;

/** Os avisos inativos (cad031GridAvisosIndexInativos): reativa pela ficha. */
final class Tela extends Avisos
{
    public function titulo(): string
    {
        return 'Avisos inativos';
    }
}
