<?php

namespace Fx\Prog\Imp\Quotationdespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Podespesas\Regras as DaPo;

final class Regras extends DaPo
{
    protected const COMPRA = Compra::Quotation;
}
