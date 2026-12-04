<?php

namespace Fx\Prog\Cad\Fornecedores;

use Fx\Prog\Cad\D024\Papel;
use Fx\Prog\Cad\D024\Regras as Base;

final class Regras extends Base
{
    protected function papel(): Papel
    {
        return Papel::fornecedor();
    }
}
