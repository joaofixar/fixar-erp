<?php

namespace Fx\Prog\Imp\Quotationdespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Podespesas\Formulario as DaPo;

final class Formulario extends DaPo
{
    protected const COMPRA = Compra::Quotation;
}
