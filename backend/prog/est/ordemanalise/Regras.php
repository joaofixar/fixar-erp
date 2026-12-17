<?php

namespace Fx\Prog\Est\Ordemanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** A análise vê a OC da empresa da sessão, como a lista (est/ordens/Grade.php). */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T224_Id FROM T224 WHERE T224_Id = ? AND T224_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }
}
