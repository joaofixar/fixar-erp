<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Contexto;

/**
 * pagamentoNota (EST004.php:232): apaga as parcelas e regrava. O IPI e a sobra de centavos
 * ficam na primeira. O vencimento é a emissão mais o intervalo vezes o número da parcela.
 */
final class Parcelas
{
    public const INTERVALO = 'Informe o número de parcelas e o intervalo em dias.';

    /** @return array{ok: bool, geral?: string} */
    public static function gerar(Contexto $contexto, string $id, array $dados): array
    {
        if (!$contexto->pode(189)) {
            return array('ok' => false, 'geral' => Nota::SEM_PERMISSAO);
        }
        $nota = Nota::daEmpresa($contexto, $id);
        if ($nota === null) {
            return array('ok' => false, 'geral' => Nota::NAO_ENCONTRADA);
        }
        $travada = Nota::travada($nota);
        if ($travada !== null) {
            return array('ok' => false, 'geral' => $travada);
        }
        $n = (int) ($dados['numero'] ?? 0);
        $intervalo = (int) ($dados['intervalo'] ?? 0);
        if ($n < 0 || $intervalo < 0 || ($n > 0 && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($nota['T013_Data_Emissao'] ?? '')))) {
            return array('ok' => false, 'geral' => self::INTERVALO);
        }
        $sql = array('DELETE FROM T154 WHERE T154_T013_Id = ' . $id);
        $auditorias = array();
        $total = (float) ($nota['T013_Valor_Total'] ?? 0);
        $ipi = (float) ($nota['T013_Valor_Total_IPI'] ?? 0);
        $portador = (int) ($dados['portador'] ?? 0);
        $emissao = (string) $nota['T013_Data_Emissao'];
        if ($n > 0) {
            $base = ($total - $ipi) / $n;
            $fechado = round(round($base, 2) * $n + $ipi, 2);
            $sobra = round($total - $fechado, 2);
            for ($x = 1; $x <= $n; $x++) {
                $valor = $x === 1 ? $base + $ipi + $sobra : $base;
                $dias = $intervalo * $x;
                $auditorias[] = array('I', 'T154', count($sql), array('T154_T013_Id' => array(null, $id), 'T154_Numero_Parcela' => array(null, (string) $x)));
                $sql[] = 'INSERT INTO T154 (T154_T013_Id, T154_D031_Id, T154_Numero_Parcela, T154_Prazos_Dias, T154_Data_Vencimento, T154_Valor_Parcela)'
                    . ' VALUES (' . $id . ", '" . $portador . "', '" . $x . "', '" . $dias . "', DATE_ADD('" . $emissao . "', INTERVAL " . $dias . ' DAY), '
                    . "'" . number_format($valor, 2, '.', '') . "')";
            }
        }
        return Nota::gravar($contexto, $sql, $auditorias);
    }
}
