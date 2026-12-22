<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A nota da empresa da sessão (a lista do ven003 filtra por T007_C004_Id, grid.php:177). */
final class Regras extends Base
{
    public const SO_CONSULTA = 'A nota emitida é só para consulta; use os comandos da lista.';

    /** A ficha é só leitura (ticket 07); a edição espera a pergunta 7 da spec. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::SO_CONSULTA;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T007_Id FROM T007 WHERE T007_Id = ? AND T007_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }
}
