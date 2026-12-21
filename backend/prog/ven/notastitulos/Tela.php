<?php

namespace Fx\Prog\Ven\Notastitulos;

use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * Os títulos a receber da nota (o ven003GridPagamentosTitulos, src/hardness3/prog/ven/ven003/grid.php:1685).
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
        return 'Título a receber';
    }

    public function nome(): string
    {
        return 'Títulos a receber da nota';
    }

    public function inclui(): bool
    {
        return false;
    }
}
