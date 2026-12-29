<?php

namespace Fx\Prog\Imp\Gerarpo;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Gerardi\Regras as DaDi;

final class Regras extends DaDi
{
    protected const COMPRA = Compra::Quotation;
    protected const QUANTIDADE = 'T294_Quantidade_PO';
}
