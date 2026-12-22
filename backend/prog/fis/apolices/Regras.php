<?php

namespace Fx\Prog\Fis\Apolices;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A apólice se grava na ficha da seguradora e é da empresa da seguradora (D172_C004_Id). */
final class Regras extends Base
{
    public const SEM_SEGURADORA = 'A apólice se grava na ficha da seguradora.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return (string) ($pedido->campos['D173_D172_Id'] ?? '') === '' ? self::SEM_SEGURADORA : null;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D172_C004_Id AS empresa FROM D173 JOIN D172 ON D172_Id = D173_D172_Id WHERE D173_Id = ? LIMIT 1', array($id));
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }
}
