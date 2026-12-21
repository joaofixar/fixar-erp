<?php

namespace Fx\Prog\Cad\Comexconfig;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Regras as Base;

/**
 * O porto incluído fica com a empresa atual (cad017/form.php:53). A lista do legado não filtra por empresa.
 */
final class Regras extends Base
{
    /** O incluído fica com a empresa atual (o campo oculto D118_C004_Id do legado). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE D118 SET D118_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE D118_Id = ' . Literal::texto($id));
    }
}
