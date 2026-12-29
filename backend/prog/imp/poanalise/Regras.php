<?php

namespace Fx\Prog\Imp\Poanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/** A PO da empresa que está na fila de quem pergunta. Se ainda está em análise, o comando confere com ela travada. */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T295_Id FROM T295 LEFT JOIN C007 AS comprador ON comprador.C007_Id = T295_C007_Id WHERE T295_Id = ? AND T295_C004_Id = ? AND ' . Alcada::filtroDaFila($contexto),
            array($id, $contexto->empresa)
        );
        return is_array($linhas) && $linhas !== array();
    }
}
