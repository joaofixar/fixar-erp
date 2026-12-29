<?php

namespace Fx\Prog\Imp\Didespesadocumentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Prog\Imp\Didespesas\Regras as DaDespesa;
use Fx\Prog\Imp\Didocumentos\Regras as DaDi;

final class Regras extends DaDi
{
    public const SEM_DESPESA = 'Despesa não encontrada.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $despesa = $pedido->campos['T155_T168_Id'] ?? null;
        if ($despesa === null && (string) $pedido->acaoId !== '') {
            return null;
        }
        return (new DaDespesa())->pertence($contexto, (string) $despesa) ? null : self::SEM_DESPESA;
    }

    /** O documento é também da D.I. da despesa (form.php:1412-1413). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array_merge($this->depoisDeAlterar($contexto, $id), parent::depoisDeIncluir($contexto, $id));
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array('UPDATE T155 SET T155_T075_Id = (SELECT T168_T075_Id FROM T168 WHERE T168_Id = T155_T168_Id) WHERE T155_Id = ' . $id);
    }
}
