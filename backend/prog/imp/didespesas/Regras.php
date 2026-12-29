<?php

namespace Fx\Prog\Imp\Didespesas;

use Fx\Dominio\Comex\OrdemDasDespesas;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;

/** A despesa da D.I.: a ordem dentro dela e a trava da fórmula, que o cálculo não executa (ADR 0073). */
final class Regras extends Base
{
    public const MODELO_1 = 'No modelo de cálculo 1 vale o Valor lançado, sem confirmação. Informe nele o que foi pago.';
    public const FORMULA = 'Despesa por fórmula não é calculada aqui. Escolha Valor fixo ou informe o valor confirmado.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T168_Id FROM T168 JOIN T075 ON T075_Id = T168_T075_Id WHERE T168_Id = ? AND T075_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return DaDi::semDi($contexto, $pedido, 'T168_T075_Id');
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $confirmado = preg_match('/[1-9]/', (string) ($pedido->campos['T168_Valor_Confirmado'] ?? '')) === 1;
        if ($confirmado && self::modelo($contexto, 'T075_Id = IFNULL((SELECT T168_T075_Id FROM T168 WHERE T168_Id = ?), ?)', array((string) $pedido->acaoId, (string) ($pedido->campos['T168_T075_Id'] ?? ''))) === '1') {
            return array('T168_Valor_Confirmado' => self::MODELO_1);
        }
        // A célula manda só o próprio campo: apagar o confirmado confere o tipo gravado.
        $campo = isset($pedido->campos['T168_Flag_Tipo']) ? 'T168_Flag_Tipo' : 'T168_Valor_Confirmado';
        if ($confirmado || !isset($pedido->campos[$campo])) {
            return array();
        }
        $tipo = $pedido->campos['T168_Flag_Tipo']
            ?? $contexto->banco?->consultar('SELECT T168_Flag_Tipo AS tipo FROM T168 WHERE T168_Id = ?', array((string) $pedido->acaoId))[0]['tipo'] ?? '';
        return $tipo === 'F' ? array($campo => self::FORMULA) : array();
    }

    /**
     * O modelo de cálculo da D.I. O 1 soma as despesas pelo valor lançado, e o Hardness não lhe dá pacote nem confirmação
     * (imp003GridDespesas, grid.php:1122-1155).
     *
     * @param list<string> $valores
     */
    public static function modelo(Contexto $contexto, string $onde, array $valores): string
    {
        $linhas = $contexto->banco?->consultar('SELECT T075_Modelo_Calculos FROM T075 WHERE ' . $onde, $valores);
        return is_array($linhas) ? (string) ($linhas[0]['T075_Modelo_Calculos'] ?? '') : '';
    }

    /** A incluída vai para o fim (form.php:1894-1897). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE T168 SET T168_Ordem = ' . OrdemDasDespesas::proxima($contexto, 'T168', 'T168_T075_Id', $id) . ' WHERE T168_Id = ' . $id);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        $linhas = $contexto->banco?->consultar('SELECT T168_T075_Id AS di, T168_Ordem AS ordem FROM T168 WHERE T168_Id = ?', array($id));
        return is_array($linhas) && isset($linhas[0])
            ? OrdemDasDespesas::renumerar($contexto, 'T168', 'T168_T075_Id', (string) $linhas[0]['di'], $id, (int) $linhas[0]['ordem'])
            : false;
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return OrdemDasDespesas::renumerar($contexto, 'T168', 'T168_T075_Id', (string) ($registro['T168_T075_Id'] ?? ''), $id, null);
    }
}
