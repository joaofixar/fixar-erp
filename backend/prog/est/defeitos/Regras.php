<?php

namespace Fx\Prog\Est\Defeitos;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O defeito é do produto da empresa da sessão (est003/grid.php:942 e form.php:345). */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T206_Id FROM T206 LEFT JOIN D009 ON D009_Id = T206_D009_Id'
            . ' WHERE T206_Id = ? AND D009_C004_Id = ? /* fx_estoque_defeito */ LIMIT 1',
            array($id, $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        // A célula da marca não manda o produto: só a inclusão e a alteração da ficha conferem.
        if (!array_key_exists('T206_D009_Id', $pedido->campos)) {
            return array();
        }
        $produto = trim((string) $pedido->campos['T206_D009_Id']);
        if (!ctype_digit($produto) || $contexto->banco === null) {
            return array('T206_D009_Id' => 'Informe o produto.');
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D009_Id FROM D009 WHERE D009_Id = ? AND D009_C004_Id = ? /* fx_estoque_produto_empresa */',
            array($produto, $contexto->empresa),
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('T206_D009_Id' => 'O produto não é desta empresa.');
        }
        return array();
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        // O solicitante é quem lançou (est003/form.php:402, o usuário da sessão).
        return array(
            'UPDATE T206 SET T206_C007_Id = ' . Literal::texto((string) $contexto->usuario) . ' WHERE T206_Id = ' . $id,
        );
    }
}
