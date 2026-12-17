<?php

namespace Fx\Prog\Est\Ordemparcelas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T226 JOIN T224 ON T224_Id = T226_T224_Id WHERE T226_Id = ? AND T224_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }
}
