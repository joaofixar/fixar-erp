<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O S.R.M. só consulta o fornecedor: o srm001 não tem inclusão. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return 'O fornecedor se cadastra em Cadastros > Fornecedores.';
    }
}
