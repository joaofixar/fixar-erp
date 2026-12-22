<?php

namespace Fx\Prog\Est\Balanco;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A locação contada é a da empresa da sessão. O balanço não cria locação. */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T066_Id FROM T066 LEFT JOIN D009 ON D009_Id = T066_D009_Id'
            . ' WHERE T066_Id = ? AND D009_C004_Id = ? /* fx_estoque_locacao */ LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? 'O balanço altera a locação que já existe.' : null;
    }
}
