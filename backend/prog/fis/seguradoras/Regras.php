<?php

namespace Fx\Prog\Fis\Seguradoras;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Regras as Base;

/**
 * A seguradora é da empresa atual (cad066/grid.php:40, form.php:74).
 */
final class Regras extends Base
{
    /** O de outra empresa não abre, não grava nem exclui. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D172_C004_Id AS empresa FROM D172 WHERE D172_Id = ? LIMIT 1', array($id));
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    /** O incluído fica com a empresa atual (o campo oculto D172_C004_Id do legado). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D172 SET D172_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE D172_Id = ' . Literal::texto($id));
    }
}
