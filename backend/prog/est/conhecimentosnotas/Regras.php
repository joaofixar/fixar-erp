<?php

namespace Fx\Prog\Est\Conhecimentosnotas;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A nota é do conhecimento da empresa. A saída só entra se a nota emitida existe (form.php:784-799). */
final class Regras extends Base
{
    public const NAO_ENCONTRADA = 'Nota não encontrada!';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T085_Id FROM T085 JOIN T084 ON T084_Id = T085_T084_Id WHERE T085_Id = ' . $id
            . ' AND T084_C004_Id = ' . $contexto->empresa
        );
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if ((string) $pedido->acaoId !== '' || ($pedido->campos['T085_Flag_Tipo_Nota'] ?? '') !== 'S' || $contexto->banco === null) {
            return null;
        }
        return $this->notaEmitida($contexto, (string) ($pedido->campos['T085_Numero_Nota_Fiscal'] ?? '')) === ''
            ? self::NAO_ENCONTRADA
            : null;
    }

    /** form.php:799: a saída grava o T007 e marca a nota como lançada. */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_cte_incluida' AS fx_origem, T085_Flag_Tipo_Nota, T085_Numero_Nota_Fiscal FROM T085 WHERE T085_Id = " . $id
        );
        $tipo = is_array($linhas) ? (string) ($linhas[0]['T085_Flag_Tipo_Nota'] ?? '') : '';
        $numero = is_array($linhas) ? (string) ($linhas[0]['T085_Numero_Nota_Fiscal'] ?? '') : '';
        if ($tipo !== 'S') {
            return array();
        }
        $nota = $this->notaEmitida($contexto, $numero);
        if ($nota === '') {
            return array();
        }
        return array(
            'UPDATE T085 SET T085_T007_Id = ' . $nota . ", T085_Flag_Fechado = 'S' WHERE T085_Id = " . $id,
        );
    }

    private function notaEmitida(Contexto $contexto, string $numero): string
    {
        if ($numero === '' || $contexto->banco === null) {
            return '';
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_cte_saida' AS fx_origem, T007_Id FROM T007 WHERE T007_Numero_Nota_Fiscal = " . Literal::texto($numero)
            . " AND T007_Flag_Cancelada = 'N' AND T007_C004_Id = " . $contexto->empresa
        );
        return is_array($linhas) ? (string) ($linhas[0]['T007_Id'] ?? '') : '';
    }
}
