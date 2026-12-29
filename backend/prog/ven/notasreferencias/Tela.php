<?php

namespace Fx\Prog\Ven\Notasreferencias;

use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * As notas que esta nota referencia (o ven003GridReferenciada, src/hardness3/prog/ven/ven003/grid.php:1378).
 * Só existe como lista filha de ven/notas.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Notas::PERMISSAO;
    }

    public function titulo(): string
    {
        return 'Nota referenciada';
    }

    public function nome(): string
    {
        return 'Notas referenciadas';
    }

    public function travaCampos(): bool
    {
        return true;
    }

    public function exclui(): bool
    {
        return true;
    }
}
