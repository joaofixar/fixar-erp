<?php

namespace Fx\Prog\Cad\Variaveisipv;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Regras as Base;

/** A variável é da empresa atual (cad060/grid.php:59-61 e form_func-ajax.php:11). */
final class Regras extends Base
{
    /** A de outra empresa não abre, não grava nem exclui. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT T249_C004_Id AS empresa FROM T249 WHERE T249_Id = ? LIMIT 1', array($id));
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE T249 SET T249_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE T249_Id = ' . Literal::texto($id));
    }
}
