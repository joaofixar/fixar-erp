<?php

namespace Fx\Prog\Fis\Icms;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A linha da UF é da empresa atual e já existe: altera, não inclui. */
final class Regras extends Base
{
    public const NAO_INCLUI = 'O ICMS não se inclui: cada UF já tem a sua linha.';

    /** A lista só mostra a empresa atual (grid.php:41): a linha de outra não abre nem grava. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D053_C004_Id AS empresa FROM D053 WHERE D053_Id = ' . Literal::texto($id) . ' LIMIT 1');
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $pedido->acaoId === null || $pedido->acaoId === '' ? self::NAO_INCLUI : null;
    }
}
