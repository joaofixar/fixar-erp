<?php

namespace Fx\Prog\Imp\Emergencia;

use Fx\Prog\Imp\Compras\Tela as DoEstoque;
use Fx\Prog\Imp\Cotacaoemergencia\Tela as Cotacao;

/** As compras internacionais de quem tem a C029 259 sem a 258: a cotação de emergência com as outras ao lado, como a est/emergencia. */
final class Tela extends Cotacao
{
    public function nome(): string
    {
        return 'Cotação Emergência';
    }

    public function abasDaLista(): array
    {
        return DoEstoque::EMERGENCIA;
    }
}
