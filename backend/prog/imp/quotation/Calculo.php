<?php

namespace Fx\Prog\Imp\Quotation;

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Imp\Po\Calculo as DaPo;

/** O Calcular da Quotation (IMP004.php:113, 2414 e 2501). */
final class Calculo extends DaPo
{
    protected const COMPRA = Compra::Quotation;

    public const FALHA = 'Não foi possível calcular a Quotation. Tente de novo.';
}
