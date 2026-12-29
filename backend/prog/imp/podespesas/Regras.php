<?php

namespace Fx\Prog\Imp\Podespesas;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\OrdemDasDespesas;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A despesa da PO: a ordem dentro dela e a trava da fórmula, que o cálculo não executa (ADR 0073). */
class Regras extends Base
{
    protected const COMPRA = Compra::Po;

    public const FORMULA = 'Despesa por fórmula não é calculada aqui. Escolha Valor fixo.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(static::COMPRA->traduzir('SELECT T300_Id FROM T300 JOIN T295 ON T295_Id = T300_T295_Id WHERE T300_Id = ? AND T295_C004_Id = ?'), array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    /** Pela rota própria da despesa, a PO vem do navegador. */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $po = $pedido->campos[static::COMPRA->traduzir('T300_T295_Id')] ?? null;
        return ($po === null && (string) $pedido->acaoId !== '') || static::COMPRA->pertence($contexto, (string) $po) ? null : static::COMPRA->naoEncontrada();
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $n = static::COMPRA->traduzir(...);
        return ($pedido->campos[$n('T300_Flag_Tipo')] ?? '') === 'F' ? array($n('T300_Flag_Tipo') => self::FORMULA) : array();
    }

    /** A incluída vai para o fim. */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        $n = static::COMPRA->traduzir(...);
        return array($n('UPDATE T300 SET T300_Ordem = ') . OrdemDasDespesas::proxima($contexto, $n('T300'), $n('T300_T295_Id'), $id) . $n(' WHERE T300_Id = ') . $id);
    }

    /** processarOrdemDespesa (IMP005.php:2864). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array|false
    {
        $n = static::COMPRA->traduzir(...);
        $linhas = $contexto->banco?->consultar($n('SELECT T300_T295_Id AS po, T300_Ordem AS ordem FROM T300 WHERE T300_Id = ?'), array($id));
        return is_array($linhas) && isset($linhas[0])
            ? OrdemDasDespesas::renumerar($contexto, $n('T300'), $n('T300_T295_Id'), (string) $linhas[0]['po'], $id, (int) $linhas[0]['ordem'])
            : false;
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        $n = static::COMPRA->traduzir(...);
        return OrdemDasDespesas::renumerar($contexto, $n('T300'), $n('T300_T295_Id'), (string) ($registro[$n('T300_T295_Id')] ?? ''), $id, null);
    }
}
