<?php

namespace Fx\Prog\Imp\Quotationdespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Podespesas\Tela as DaPo;

/** As despesas previstas da Quotation (T299, imp004GridDespesas, src/hardness3/prog/imp/imp004): lista filha de imp/quotation. */
final class Tela extends DaPo
{
    protected const COMPRA = Compra::Quotation;
}
