<?php

namespace Fx\Prog\Rel\Resumovendedor;

/**
 * Os três meses do resumo, com as datas e a cota da programação de vendas (C007_Programacao_Vendas),
 * um texto com uma linha por semana: "01/2026 29/12-04/01 1.500,50" (mês, de-até, cota). A
 * programação saiu da ficha do usuário (ADR 0067): o mês sem ela é o do calendário, sem cota (o
 * legado para com um aviso, grid.php:2495 e :2539).
 */
final class Programacao
{
    public const MESES = array('Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro');

    /**
     * Os dois meses anteriores e o pedido. A cota é a soma dos textos (a da semana, pela posição);
     * as semanas e as datas são as do último, como no legado (grid.php:2500 a :2533).
     *
     * @param list<string> $textos
     * @return list<array{nome: string, inicio: string, fim: string, cota: float|null, semanas: list<array{inicio: string, fim: string, cota: float|null}>}>
     */
    public static function ler(array $textos, int $mes, int $ano): array
    {
        $meses = array();
        foreach (array(2, 1, 0) as $antes) {
            $dia = (new \DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes)))->modify("-{$antes} months");
            $semanas = self::doCalendario($dia);
            $cotas = array();
            foreach ($textos as $texto) {
                $lidas = self::semanas($texto, (int) $dia->format('n'), (int) $dia->format('Y'));
                $semanas = $lidas === array() ? $semanas : $lidas;
                foreach ($lidas as $indice => $semana) {
                    $cotas[$indice] = ($cotas[$indice] ?? 0) + $semana['cota'];
                }
            }
            foreach (array_keys($semanas) as $indice) {
                $semanas[$indice]['cota'] = $cotas[$indice] ?? null;
            }
            $meses[] = array(
                'nome' => self::MESES[(int) $dia->format('n') - 1] . ' ' . $dia->format('Y'),
                'inicio' => min(array_column($semanas, 'inicio')),
                'fim' => max(array_column($semanas, 'fim')),
                'cota' => $cotas === array() ? null : array_sum($cotas),
                'semanas' => $semanas,
            );
        }
        return $meses;
    }

    /** De segunda a sexta, com as pontas; feriado não desconta, como no legado (grid.php:3265). */
    public static function diasUteis(string $inicio, string $fim): int
    {
        return count(array_filter(self::dias($inicio, $fim), static fn (string $dia): bool => (int) date('N', (int) strtotime($dia)) <= 5));
    }

    /** @return list<string> */
    public static function dias(string $inicio, string $fim): array
    {
        $dias = array();
        for ($dia = new \DateTimeImmutable($inicio); $dia->format('Y-m-d') <= $fim; $dia = $dia->modify('+1 day')) {
            $dias[] = $dia->format('Y-m-d');
        }
        return $dias;
    }

    /** @return list<array{inicio: string, fim: string, cota: float}> */
    private static function semanas(string $texto, int $mes, int $ano): array
    {
        preg_match_all(sprintf('#^%02d/%04d +(\d{1,2})/(\d{1,2})-(\d{1,2})/(\d{1,2}) +([\d.,]+)#m', $mes, $ano), $texto, $linhas, PREG_SET_ORDER);
        $semanas = array();
        foreach ($linhas as [, $deDia, $deMes, $ateDia, $ateMes, $cota]) {
            $inicio = self::data((int) $deDia, (int) $deMes, $mes, $ano);
            $fim = self::data((int) $ateDia, (int) $ateMes, $mes, $ano);
            if ($inicio !== null && $fim !== null && $inicio <= $fim) {
                $semanas[] = array('inicio' => $inicio, 'fim' => $fim, 'cota' => (float) str_replace(array('.', ','), array('', '.'), $cota));
            }
        }
        return $semanas;
    }

    /** O dia no ano mais perto do mês programado: dezembro no programa de janeiro é do ano anterior, e o contrário. */
    private static function data(int $dia, int $mesDoDia, int $mes, int $ano): ?string
    {
        $ano += ($mes - $mesDoDia > 6 ? 1 : 0) - ($mesDoDia - $mes > 6 ? 1 : 0);
        return checkdate($mesDoDia, $dia, $ano) ? sprintf('%04d-%02d-%02d', $ano, $mesDoDia, $dia) : null;
    }

    /**
     * As semanas do mês, de segunda a domingo.
     *
     * @return list<array{inicio: string, fim: string, cota: null}>
     */
    private static function doCalendario(\DateTimeImmutable $primeiro): array
    {
        $semanas = array();
        foreach (self::dias($primeiro->format('Y-m-d'), $primeiro->format('Y-m-t')) as $dia) {
            if ($semanas === array() || date('N', (int) strtotime($dia)) === '1') {
                $semanas[] = array('inicio' => $dia, 'fim' => $dia, 'cota' => null);
            }
            $semanas[count($semanas) - 1]['fim'] = $dia;
        }
        return $semanas;
    }
}
