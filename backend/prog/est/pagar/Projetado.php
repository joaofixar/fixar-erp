<?php

namespace Fx\Prog\Est\Pagar;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;

/**
 * O saldo projetado da T018 (src/hardness3/prog/srm/srm001/grid.php:2334-2351): o orçamento da empresa com
 * saldo cujo vencimento (ano, mês e o dia da conta D014) cai no período do filtro Vencimento. Sem período
 * o legado não consulta e mostra zero. Recebe o filtro como a lista: T015_Data_Vencimento[0] e [1].
 */
final class Projetado
{
    private const VENCIMENTO = "STR_TO_DATE(CONCAT(T018_Ano,'-',T018_Mes,'-',D014_Dia_Vencimento), '%Y-%m-%d')";

    /** @return array{projetado: string}|array{erro: string}|null */
    public static function doPeriodo(Contexto $contexto, array $dados): ?array
    {
        $periodo = $dados['T015_Data_Vencimento'] ?? array();
        if (!is_array($periodo)) {
            return null;
        }
        $onde = '';
        $valores = array((int) $contexto->empresa);
        foreach (array(0 => '>=', 1 => '<=') as $lado => $operador) {
            // Como o filtro da lista (framework/src/Grade/Filtro.php:92-98): lado vazio ou inválido não entra.
            $dia = Validacao::dataIso((string) ($periodo[$lado] ?? ''));
            if ($dia === null) {
                continue;
            }
            $onde .= ' AND ' . self::VENCIMENTO . ' ' . $operador . ' ?';
            $valores[] = $dia;
        }
        if ($onde === '') {
            return array('projetado' => '0');
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT SUM(T018_Valor_Saldo) as Saldo FROM T018 LEFT JOIN D014 ON T018_D014_Id=D014_Id'
            . ' WHERE T018_C004_Id = ? AND T018_Valor_Saldo > 0 AND (T018_Ano > 0 AND T018_Mes > 0 AND D014_Dia_Vencimento > 0)' . $onde,
            $valores
        );
        if (!is_array($linhas)) {
            return array('erro' => 'Não foi possível calcular o saldo projetado.');
        }
        return array('projetado' => (string) ($linhas[0]['Saldo'] ?? '0'));
    }
}
