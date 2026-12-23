<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O conhecimento da empresa (est005/form.php:551 e grid.php:84). */
final class Regras extends Base
{
    public const REPETIDO = 'Este conhecimento já foi lançado! Favor verificar.';
    public const NOTAS_ABERTAS = 'Não é possível finalizar o conhecimento, pois existem notas relacionadas que não foram lançadas.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T084_Id FROM T084 WHERE T084_Id = ' . $id . ' AND T084_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $id = (string) $pedido->acaoId;
        if ($id === '') {
            $transportadora = (string) ($pedido->campos['T084_D022_Id'] ?? '');
            $numero = (string) ($pedido->campos['T084_Numero_Conhecimento'] ?? '');
            if ($transportadora === '' || $numero === '' || $contexto->banco === null) {
                return null;
            }
            $linhas = $contexto->banco->consultar(
                "SELECT 'fx_cte_repetido' AS fx_origem, T084_Id FROM T084 WHERE T084_D022_Id = " . Literal::texto($transportadora)
                . ' AND T084_Numero_Conhecimento = ' . Literal::texto($numero) . ' AND T084_C004_Id = ' . $contexto->empresa
            );
            return $linhas === false ? Escrita::FALHA_LEITURA : ($linhas !== array() ? self::REPETIDO : null);
        }
        if (($pedido->campos['T084_Flag_Fechado'] ?? '') !== 'S' || $contexto->banco === null) {
            return null;
        }
        $abertas = $contexto->banco->consultar(
            "SELECT 'fx_cte_abertas' AS fx_origem, T085_Id FROM T085 WHERE T085_T084_Id = " . $id . " AND T085_Flag_Fechado = 'N'"
        );
        return $abertas === false ? Escrita::FALHA_LEITURA : ($abertas !== array() ? self::NOTAS_ABERTAS : null);
    }

    /** A empresa, quem lançou e a entrada, que a lista filtra (grid.php:84-85). O CNPJ copia o da transportadora (form.php:567). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array(
            'UPDATE T084 SET T084_C004_Id = ' . $contexto->empresa . ', T084_C007_Id = ' . $contexto->usuario
            . ", T084_Flag_Entrada_Saida = 'E', T084_Cnpj_Transportadora = (SELECT D022_Cnpj FROM D022 WHERE D022_Id = T084_D022_Id)"
            . ' WHERE T084_Id = ' . $id,
        );
    }
}
