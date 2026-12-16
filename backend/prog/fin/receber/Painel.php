<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;

/**
 * O que a janela do título mostra além dos campos, igual no receber e no pagar: a conta corrente
 * (do valor ao saldo, com baixas e estornos), a linha do tempo (lançamentos, vencimento e
 * emissão) e o resumo da pessoa no financeiro (em aberto, vencido e, no receber, o limite).
 */
final class Painel
{
    /**
     * Os lançamentos normalizados: valor > 0 é baixa e < 0 é estorno, no sentido do título.
     *
     * @param list<array{data: string, banco: string, portador: string, motivo: string, valor: float}> $lancamentos
     * @param array{duplicata: float, juros: float, desconto: float, taxas: ?float, total: float, baixado: float, saldo: float} $v
     * @return list<array{rotulo: string, valor: string, tom: string}>
     */
    public static function contaCorrente(array $v, array $lancamentos, string $baixa): array
    {
        $baixas = 0.0;
        $estornos = 0.0;
        foreach ($lancamentos as $l) {
            if ($l['valor'] > 0) {
                $baixas += $l['valor'];
            } else {
                $estornos -= $l['valor'];
            }
        }
        $linhas = array(
            array('rotulo' => 'Valor da duplicata', 'valor' => Titulos::valor($v['duplicata']), 'tom' => ''),
            array('rotulo' => '+ Juros e acréscimos', 'valor' => Titulos::valor($v['juros']), 'tom' => 'apagado'),
            array('rotulo' => '− Descontos', 'valor' => Titulos::valor($v['desconto']), 'tom' => 'apagado'),
        );
        if ($v['taxas'] !== null) {
            $linhas[] = array('rotulo' => '− Taxas do portador', 'valor' => Titulos::valor($v['taxas']), 'tom' => 'apagado');
        }
        $linhas[] = array('rotulo' => '= Total', 'valor' => Titulos::valor($v['total']), 'tom' => 'total');
        if ($baixas > 0) {
            $linhas[] = array('rotulo' => '− ' . $baixa . ' em ' . self::vezes(count(array_filter($lancamentos, static fn (array $l): bool => $l['valor'] > 0))), 'valor' => Titulos::valor($baixas), 'tom' => 'entrada');
        }
        if ($estornos > 0) {
            $linhas[] = array('rotulo' => '+ Estornado', 'valor' => Titulos::valor($estornos), 'tom' => 'estorno');
        }
        // A carga da produção não trouxe a T019: o baixado do título pode não ter lançamento.
        $semLancamento = round($v['baixado'] - ($baixas - $estornos), 2);
        if (abs($semLancamento) >= 0.01) {
            $linhas[] = array('rotulo' => '− ' . $baixa . ' sem lançamento', 'valor' => Titulos::valor($semLancamento), 'tom' => 'entrada');
        }
        $linhas[] = array('rotulo' => '= Saldo', 'valor' => Titulos::valor($v['saldo']), 'tom' => 'saldo');
        return $linhas;
    }

    /**
     * A linha do tempo, o mais recente primeiro: os lançamentos, o vencimento que passou sem
     * quitar e a emissão.
     *
     * @param list<array{data: string, banco: string, portador: string, motivo: string, valor: float}> $lancamentos
     * @return list<array{quando: string, quem: string, texto: string, sinal: string}>
     */
    public static function eventos(array $lancamentos, string $baixa, string $emissao, string $vencimento, bool $vencido, string $origem): array
    {
        $eventos = array();
        $ordem = 0;
        foreach ($lancamentos as $l) {
            $estorno = $l['valor'] < 0;
            $eventos[] = array($l['data'], $ordem++, array(
                'quando' => $l['data'],
                'quem' => $l['banco'] !== '' ? $l['banco'] : 'Banco/caixa',
                'texto' => ($estorno ? 'Estorno de ' : $baixa . ' ')
                    . Titulos::valor(abs($l['valor']))
                    . ($l['portador'] !== '' ? ' · ' . $l['portador'] : '')
                    . ($l['motivo'] !== '' ? ' · ' . $l['motivo'] : ''),
                'sinal' => $estorno ? 'estorno' : 'baixa',
            ));
        }
        if ($vencido && $vencimento !== '') {
            $eventos[] = array($vencimento, $ordem++, array('quando' => $vencimento, 'quem' => '', 'texto' => 'Venceu sem quitar', 'sinal' => 'alerta'));
        }
        if ($emissao !== '') {
            $eventos[] = array($emissao, -1, array('quando' => $emissao, 'quem' => '', 'texto' => $origem, 'sinal' => 'inicio'));
        }
        usort($eventos, static fn (array $a, array $b): int => array($b[0], $b[1]) <=> array($a[0], $a[1]));
        return array_map(static fn (array $e): array => $e[2], $eventos);
    }

    /**
     * Em aberto e vencido da pessoa nesta empresa (títulos não reparcelados), e no receber o
     * limite de crédito e o que sobra dele.
     *
     * @return array{abertos: string, aberto: string, vencidos: string, vencido: string, limite: string, livre: string, livreNegativo: bool}|null
     */
    public static function resumo(Contexto $contexto, string $tipo, string $pessoa): ?array
    {
        if (!ctype_digit($pessoa) || $pessoa === '0' || $contexto->banco === null) {
            return null;
        }
        $receber = $tipo === 'receber';
        $sql = $receber
            ? 'SELECT COUNT(*) AS Quantos, IFNULL(SUM(T002_Valor_Saldo), 0) AS Aberto,'
                . ' COUNT(IF(T002_Data_Vencimento < CURDATE(), 1, NULL)) AS Vencidos, IFNULL(SUM(IF(T002_Data_Vencimento < CURDATE(), T002_Valor_Saldo, 0)), 0) AS Vencido,'
                . ' (SELECT D024_Valor_Limite FROM D024 WHERE D024_Id = ' . $pessoa . ') AS Limite'
                . ' FROM T002 WHERE T002_D024_Id = ' . $pessoa . ' AND T002_C004_Id = ' . $contexto->empresa . ' AND ' . Titulos::ABERTO
                . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T002_T002_Id_Agrupado, 0) <= 0"
            : 'SELECT COUNT(*) AS Quantos, IFNULL(SUM(T015_Valor_Saldo), 0) AS Aberto,'
                . ' COUNT(IF(T015_Data_Vencimento < CURDATE(), 1, NULL)) AS Vencidos, IFNULL(SUM(IF(T015_Data_Vencimento < CURDATE(), T015_Valor_Saldo, 0)), 0) AS Vencido'
                . ' FROM T015 WHERE T015_D024_Id = ' . $pessoa . ' AND ' . \Fx\Prog\Fin\Pagar\Titulos::daEmpresa($contexto) . ' AND ' . \Fx\Prog\Fin\Pagar\Titulos::ABERTO
                . " AND IFNULL(T015_Flag_Cancelada, 'N') <> 'S' AND IFNULL(T015_T015_Id_Agrupado, 0) <= 0";
        $linhas = $contexto->banco->consultar($sql);
        $r = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        $aberto = (float) ($r['Aberto'] ?? 0);
        $limite = (float) ($r['Limite'] ?? 0);
        return array(
            'abertos' => self::titulos((int) ($r['Quantos'] ?? 0)),
            'aberto' => Titulos::valor($aberto),
            'vencidos' => self::titulos((int) ($r['Vencidos'] ?? 0)),
            'vencido' => Titulos::valor($r['Vencido'] ?? 0),
            // Sem limite (zero) a tela não mostra o livre.
            'limite' => $receber && $limite > 0 ? Titulos::valor($limite) : '',
            'livre' => $receber && $limite > 0 ? Titulos::valor($limite - $aberto) : '',
            'livreNegativo' => $receber && $limite > 0 && $limite - $aberto < 0,
        );
    }

    /**
     * A tabela MOVIMENTOS do painel da bancada: a conta corrente do título em ordem de data, com
     * saldo corrido. Débito aumenta o que se deve (a duplicata, o acréscimo, o estorno); crédito
     * diminui (o desconto, a baixa). Sem lançamento para tudo (a carga da produção não trouxe a
     * T019), a diferença para o saldo do título fecha numa última linha.
     *
     * @param list<array{data: string, historico: string, acrescimo: bool, valor: float}> $acrescimos
     * @param list<array{data: string, banco: string, portador: string, motivo: string, valor: float}> $lancamentos
     * @return list<list<string>> Data, Histórico, Portador, Débito, Crédito, Saldo
     */
    public static function movimentos(float $duplicata, string $emissao, string $origem, array $acrescimos, array $lancamentos, string $baixa, float $saldoFinal): array
    {
        $eventos = array(array(substr($emissao, 0, 10), 0, $origem, '', $duplicata));
        $ordem = 1;
        foreach ($acrescimos as $a) {
            $eventos[] = array(substr($a['data'], 0, 10), $ordem++, $a['historico'] !== '' ? $a['historico'] : ($a['acrescimo'] ? 'Acréscimo' : 'Desconto'), '', $a['acrescimo'] ? $a['valor'] : -$a['valor']);
        }
        foreach ($lancamentos as $l) {
            $estorno = $l['valor'] < 0;
            $texto = ($estorno ? 'Estorno' : $baixa) . ($l['banco'] !== '' ? ' · ' . $l['banco'] : '') . ($l['motivo'] !== '' ? ' · ' . $l['motivo'] : '');
            $eventos[] = array(substr($l['data'], 0, 10), $ordem++, $texto, $l['portador'], -$l['valor']);
        }
        usort($eventos, static fn (array $a, array $b): int => array($a[0], $a[1]) <=> array($b[0], $b[1]));
        $saldo = 0.0;
        $linhas = array();
        foreach ($eventos as $e) {
            $saldo = round($saldo + $e[4], 2);
            $linhas[] = self::movimento(Titulos::data($e[0]), $e[2], $e[3], $e[4], $saldo);
        }
        $diferenca = round($saldoFinal - $saldo, 2);
        if (abs($diferenca) >= 0.01) {
            $linhas[] = self::movimento('', $diferenca < 0 ? $baixa . ', juros e descontos sem lançamento' : 'Acréscimos sem lançamento', '', $diferenca, $saldoFinal);
        }
        return $linhas;
    }

    /** @return list<string> */
    private static function movimento(string $data, string $historico, string $portador, float $valor, float $saldo): array
    {
        return array($data, $historico, $portador, $valor > 0 ? Titulos::valor($valor) : '', $valor < 0 ? Titulos::valor(-$valor) : '', Titulos::valor($saldo));
    }

    /** O percentual baixado do total, de 0 a 100. */
    public static function percentual(float $baixado, float $total): int
    {
        return $total > 0 ? (int) max(0, min(100, round($baixado / $total * 100))) : 0;
    }

    private static function vezes(int $n): string
    {
        return $n === 1 ? '1 vez' : $n . ' vezes';
    }

    private static function titulos(int $n): string
    {
        return $n === 1 ? '1 título' : $n . ' títulos';
    }
}
