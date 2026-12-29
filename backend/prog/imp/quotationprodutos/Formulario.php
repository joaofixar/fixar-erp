<?php

namespace Fx\Prog\Imp\Quotationprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Poprodutos\Formulario as DaPo;

/** O item da Quotation (imp004FormProdutoIncluir, imp004/form.php:800-1045). */
final class Formulario extends DaPo
{
    protected const COMPRA = Compra::Quotation;
}
