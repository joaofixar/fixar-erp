<?php

namespace Fx\Prog\Est\Rma;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O chamado é do produto da empresa da sessão (est011/grid.php:72 e form.php:50). */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T182_Id FROM T182 LEFT JOIN D009 ON D009_Id = T182_D009_Id'
            . ' WHERE T182_Id = ? AND D009_C004_Id = ? /* fx_rma */ LIMIT 1',
            array($id, (string) $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        if (!array_key_exists('T182_D009_Id', $pedido->campos)) {
            return array();
        }
        $produto = trim((string) $pedido->campos['T182_D009_Id']);
        if (!ctype_digit($produto) || $contexto->banco === null) {
            return array('T182_D009_Id' => 'Informe o produto.');
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D009_Id FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . " WHERE D009_Id = ? AND D009_C004_Id = ? AND D001_Flag_Ativo != 'N' /* fx_rma_produto */",
            array($produto, (string) $contexto->empresa),
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('T182_D009_Id' => 'O produto não é desta empresa.');
        }
        return array();
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        // Quem abriu e a empresa são da sessão (form.php:240 e 297-302), mesmo que o envio traga outra.
        return array(
            'UPDATE T182 SET T182_C007_Id = ' . Literal::texto((string) $contexto->usuario)
            . ', T182_C004_Id = ' . $contexto->empresa
            . ' WHERE T182_Id = ' . $id,
        );
    }
}
