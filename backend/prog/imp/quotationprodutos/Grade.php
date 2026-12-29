<?php

namespace Fx\Prog\Imp\Quotationprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Poprodutos\Grade as DaPo;

/** Os itens da Quotation (imp004GridProduto, imp004/grid.php:419-660). */
final class Grade extends DaPo
{
    protected const COMPRA = Compra::Quotation;
}
