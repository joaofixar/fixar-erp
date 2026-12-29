<?php

namespace Fx\Prog\Ven\Notasparcelas;

use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * As parcelas da nota (o ven003GridPagamentos, src/hardness3/prog/ven/ven003/grid.php:1282). Nascem no
 * comando Gerar parcelas da ficha; aqui se acerta vencimento, valor e portador.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Notas::PERMISSAO;
    }

    public function titulo(): string
    {
        return 'Parcela da nota';
    }

    public function nome(): string
    {
        return 'Parcelas da nota';
    }

    public function travaCampos(): bool
    {
        return true;
    }

    public function inclui(): bool
    {
        return false;
    }
}
