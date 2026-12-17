<?php

namespace Fx\Prog\Est\Geral;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O pedido é o da empresa da sessão, em qualquer status. A consulta não inclui pedido. */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T005_Id FROM T005 WHERE T005_Id = ? AND T005_C004_Id = ? /* fx_geral */ LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? 'A coleta se marca no pedido que já existe.' : null;
    }
}
