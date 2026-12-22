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
     * Os dois meses anteriores e o pedido. A cota é a soma dos textos; as datas são as do último,
     * como no legado.
     *
     * @param list<string> $textos
     * @return list<array{nome: string, inicio: string, fim: string, cota: float|null, semanas: list<array{inicio: string, fim: string, cota: float|null}>}>
     */
    public static function ler(array $textos, int $mes, int $ano): array
    {
        $meses = array();
        foreach (array(2, 1, 0) as $antes) {
            $dia = (new \DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes)))->modify("-{$antes} months");
            $semanas = array();
            foreach ($textos as $texto) {
                foreach (self::semanas($texto, (int) $dia->format('n'), (int) $dia->format('Y')) as $indice => $semana) {
                    $semana['cota'] += $semanas[$indice]['cota'] ?? 0;
                    $semanas[$indice] = $semana;
                }
            }
            $cota = $semanas === array() ? null : array_sum(array_column($semanas, 'cota'));
            $semanas = $semanas === array() ? self::doCalendario($dia) : $semanas;
            $meses[] = array(
                'nome' => self::MESES[(int) $dia->format('n') - 1] . ' ' . $dia->format('Y'),
                'inicio' => $semanas[0]['inicio'],
                'fim' => $semanas[count($semanas) - 1]['fim'],
                'cota' => $cota,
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
            // O dia que começa depois de terminar é do ano anterior (dezembro no programa de janeiro).
            $anoDoInicio = array((int) $deMes, (int) $deDia) > array((int) $ateMes, (int) $ateDia) ? $ano - 1 : $ano;
            if (!checkdate((int) $deMes, (int) $deDia, $anoDoInicio) || !checkdate((int) $ateMes, (int) $ateDia, $ano)) {
                continue;
            }
            $semanas[] = array(
                'inicio' => sprintf('%04d-%02d-%02d', $anoDoInicio, $deMes, $deDia),
                'fim' => sprintf('%04d-%02d-%02d', $ano, $ateMes, $ateDia),
                'cota' => (float) str_replace(array('.', ','), array('', '.'), $cota),
            );
        }
        return $semanas;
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
