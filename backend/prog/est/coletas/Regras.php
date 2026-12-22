<?php

namespace Fx\Prog\Est\Coletas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** A ordem avançada é da empresa da sessão (est003/grid.php:2137). */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T224_Id FROM T224 WHERE T224_Id = ? AND T224_C004_Id = ? LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }
}
