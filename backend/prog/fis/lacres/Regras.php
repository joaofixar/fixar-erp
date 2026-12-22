<?php

namespace Fx\Prog\Fis\Lacres;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Regras as Base;

/**
 * O lacre é da empresa atual (cad065/grid.php:30, form.php:62).
 */
final class Regras extends Base
{
    /** O de outra empresa não abre, não grava nem exclui. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D171_C004_Id AS empresa FROM D171 WHERE D171_Id = ? LIMIT 1', array($id));
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    /** O incluído fica com a empresa atual (o campo oculto D171_C004_Id do legado). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D171 SET D171_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE D171_Id = ' . Literal::texto($id));
    }
}
