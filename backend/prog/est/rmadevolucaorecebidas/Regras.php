<?php

namespace Fx\Prog\Est\Rmadevolucaorecebidas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** O item é de nota recebida da empresa da sessão (ven003/grid.php:2414). */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T014_Id FROM T014 LEFT JOIN T013 ON T013_Id = T014_T013_Id'
            . ' WHERE T014_Id = ? AND T013_C004_Id = ? LIMIT 1',
            array($id, (string) $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }
}
