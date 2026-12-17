<?php

namespace Fx\Prog\Est\Produtosdacompra;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** Só a lupa: o produto se cadastra em Cadastros > Produtos. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return 'O produto se cadastra em Cadastros > Produtos.';
    }
}
