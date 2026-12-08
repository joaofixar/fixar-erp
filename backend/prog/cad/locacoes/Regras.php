<?php

namespace Fx\Prog\Cad\Locacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A locação é da empresa atual; incluir, alterar e excluir pedem cada um a sua C029 (configuracoes/D004.php:11-26). */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if ($pedido->acaoId === null || $pedido->acaoId === '') {
            return $contexto->pode(262) ? null : 'Você não tem permissao para incluir locação';
        }
        return $contexto->pode(263) ? null : 'Você não tem permissao para alterar locação';
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return $contexto->pode(264) ? null : 'Você não tem permissao para excluir locação';
    }

    /** A lista só mostra a empresa atual (grid.php:44): a locação de outra não abre nem grava. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D004_C004_Id AS empresa FROM D004 WHERE D004_Id = ' . Literal::texto($id) . ' LIMIT 1');
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    /** A incluída fica com a empresa atual (form.php:51, o campo oculto D004_C004_Id). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D004 SET D004_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE D004_Id = ' . Literal::texto($id));
    }
}
