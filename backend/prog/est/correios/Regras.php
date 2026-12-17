<?php

namespace Fx\Prog\Est\Correios;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A postagem é a da empresa da sessão. Marcar grava quem postou e a hora
 * (colunaEditarUsuario do est002/grid.php:4423).
 */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T268_Id FROM T268 WHERE T268_Id = ? AND T268_C004_Id = ? /* fx_correio */ LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? 'A postagem se marca no lançamento que já existe.' : null;
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        return array(
            'UPDATE T268 SET T268_C007_Id_Postagem = ' . $contexto->usuario . ', T268_Data_Hora_Postagem = NOW()'
            . " WHERE T268_Id = " . $id . " AND T268_Flag_Postagem = 'S'",
        );
    }
}
