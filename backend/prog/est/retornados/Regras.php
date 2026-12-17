<?php

namespace Fx\Prog\Est\Retornados;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O retorno é o da empresa da sessão. A tela não inclui linha. */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T238_Id FROM T238 LEFT JOIN T006 ON T006_Id = T238_T006_Id'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id WHERE T238_Id = ? AND T005_C004_Id = ?'
            . ' /* fx_retornado */ LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? 'O retorno encerrado se tira da fila, não se inclui.' : null;
    }
}
