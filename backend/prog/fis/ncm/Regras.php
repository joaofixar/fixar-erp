<?php

namespace Fx\Prog\Fis\Ncm;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A regra é da empresa da sessão (fis003/grid.php, WHERE D149_C004_Id) e só se altera. */
final class Regras extends Base
{
    public const NAO_INCLUI = 'A regra da empresa nasce do cadastro da NCM.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $pedido->acaoId === null || $pedido->acaoId === '' ? self::NAO_INCLUI : null;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT D149_C004_Id AS empresa FROM D149 WHERE D149_Id = ? LIMIT 1', array($id));
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }
}
