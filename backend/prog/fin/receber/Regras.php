<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * Nesta fatia o Contas a Receber novo só lê: o título nasce na nota (VEN012::gerarNFContas) e
 * a inclusão, a baixa e o estorno seguem no legado até a fatia 2. Só abre título da empresa.
 */
final class Regras extends Base
{
    public const SO_CONSULTA = 'O Contas a Receber novo ainda só consulta; inclua e baixe pelo Contas a Receber do legado.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::SO_CONSULTA;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Titulos::titulo($contexto, $id) !== null;
    }
}
