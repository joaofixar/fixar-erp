<?php

namespace Fx\Prog\Est\Ordemservicoprocessos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** O processo só é desta empresa se o serviço é de uma OC dela. */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            'SELECT 1 FROM T148 JOIN T230 ON T230_Id = T148_T230_Id JOIN T224 ON T224_Id = T230_T224_Id'
            . ' WHERE T148_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa
        ) : null;
        return is_array($linhas) && $linhas !== array();
    }
}
