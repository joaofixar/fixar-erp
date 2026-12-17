<?php

namespace Fx\Prog\Est\Cotacaogrupo;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const INCLUIR = 'Os itens entram pela cotação.';
    public const FATURADO = 'O item já está numa ordem de compra.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T219 JOIN T218 ON T218_Id = T219_T218_Id WHERE T219_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /** Não inclui; o item com OC não muda o comprar (o legado mostra a OC no lugar do checkbox). */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $id = (string) $pedido->acaoId;
        if (!ctype_digit($id)) {
            return self::INCLUIR;
        }
        $oc = $contexto->banco?->consultar('SELECT 1 FROM T225 WHERE T225_T219_Id = ' . $id . ' LIMIT 1');
        return is_array($oc) && $oc !== array() ? self::FATURADO : null;
    }
}
