<?php

namespace Fx\Prog\Est\Cotacaoparcelas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T220 JOIN T218 ON T218_Id = T220_T218_Id WHERE T220_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa) : null;
        return is_array($linhas) && $linhas !== array();
    }
}
