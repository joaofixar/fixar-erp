<?php

namespace Fx\Prog\Ven\Notascce;

use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * As cartas de correção da nota (o ven003GridCCe, src/hardness3/prog/ven/ven003/grid.php:2739).
 * Só existe como lista filha de ven/notas, só para consulta (ticket 07 de .scratch/vendas-notas).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Notas::PERMISSAO;
    }

    public function titulo(): string
    {
        return 'Carta de correção';
    }

    public function nome(): string
    {
        return 'Cartas de correção da nota';
    }

    public function inclui(): bool
    {
        return false;
    }
}
