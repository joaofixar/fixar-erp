<?php

namespace Fx\Prog\Est\Estoque;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** O produto aberto daqui é o que tem estoque nesta empresa (cad020/grid.php:37). */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D009_Id FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' WHERE D049_D001_Id = ? AND D009_C004_Id = ? LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }
}
