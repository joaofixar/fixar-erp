<?php

namespace Fx\Prog\Rel;

use Fx\Framework\Grade\Filtro;

/** O período do filtro de data, para o relatório que precisa do começo e do fim separados. */
final class Periodo
{
    /** @return array{0: string, 1: string}|null o primeiro dia e o dia seguinte ao último; null se não tiver começo e fim */
    public static function dias(mixed $filtro): ?array
    {
        return preg_match("/^x >= '(\d{4}-\d{2}-\d{2})' AND x < '(\d{4}-\d{2}-\d{2})'$/", Filtro::clausula('x', 'data', $filtro), $m) === 1 ? array($m[1], $m[2]) : null;
    }
}
