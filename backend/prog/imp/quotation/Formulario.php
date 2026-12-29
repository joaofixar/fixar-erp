<?php

namespace Fx\Prog\Imp\Quotation;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Po\Formulario as DaPo;

/** O cabeçalho da Quotation (imp004FormDi, imp004/form.php:16-300). */
final class Formulario extends DaPo
{
    protected const COMPRA = Compra::Quotation;
}
