<?php

namespace Fx\Prog\Imp\Quotationdespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Podespesas\Grade as DaPo;

final class Grade extends DaPo
{
    protected const COMPRA = Compra::Quotation;
}
