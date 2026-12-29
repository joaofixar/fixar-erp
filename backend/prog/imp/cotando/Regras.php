<?php

namespace Fx\Prog\Imp\Cotando;

use Fx\Framework\Contexto;
use Fx\Prog\Imp\Gerarpo\Regras as DaGeracao;

/** Só o item que nasceu de orçamento ou pedido (est019/grid_func-ajax.php:1199); os outros são da imp/gerarpo, com a C029 260. */
final class Regras extends DaGeracao
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        return parent::pertence($contexto, $id) && self::deEmergencia($contexto, array($id));
    }

    /** @param list<string> $itens ids da T294 */
    public static function deEmergencia(Contexto $contexto, array $itens): bool
    {
        if ($itens === array()) {
            return true;
        }
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_cotando' AS fx_origem, COUNT(*) AS Fora FROM T294 WHERE T294_Id IN (" . implode(', ', array_fill(0, count($itens), '?')) . ') AND IFNULL(T294_T006_Id, 0) <= 0 AND IFNULL(T294_T004_Id, 0) <= 0',
            $itens
        );
        return is_array($linhas) && isset($linhas[0]) && (int) $linhas[0]['Fora'] === 0;
    }
}
