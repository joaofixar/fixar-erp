<?php

namespace Fx\Prog\Fis\Icmstransporte;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Regras as Base;

/** O transporte é da empresa atual. Não exclui e não confere par de UFs repetido, como o legado. */
final class Regras extends Base
{
    /** A lista só mostra a empresa atual (grid.php:476): o registro de outra não abre nem grava. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D196_C004_Id AS empresa FROM D196 WHERE D196_Id = ' . Literal::texto($id) . ' LIMIT 1');
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    /** O incluído fica com a empresa atual (form.php:474, o campo oculto D196_C004_Id). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D196 SET D196_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE D196_Id = ' . Literal::texto($id));
    }
}
