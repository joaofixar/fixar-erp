<?php

namespace Fx\Prog\Est\Rmadevolucaoemitidas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** O item é de nota da empresa da sessão (ven003/grid.php:2067). */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T008_Id FROM T008 LEFT JOIN T007 ON T007_Id = T008_T007_Id'
            . ' WHERE T008_Id = ? AND T007_C004_Id = ? LIMIT 1',
            array($id, (string) $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }
}
