<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;

/**
 * A faixa de indicadores do receber e do pagar (modelo F, ADR 0053): Vencidos, Hoje, 7 dias,
 * 30 dias e o baixado no mês, cada um com quantidade e soma do saldo, numa consulta só.
 */
final class Indicadores
{
    /**
     * @param string $recorte o WHERE comum (empresa, cancelado, reparcelado, carteira)
     * @param string $aberto o que conta como em aberto
     * @param array{baixa: string, dataDaBaixa: string, valorDaBaixa: string, rotulo: string, aba: string, abaHoje?: string} $baixado
     * @return list<array{rotulo: string, quantidade: int, soma: string, tom?: string, aba?: string}>
     */
    public static function calcular(Contexto $contexto, string $tabela, string $recorte, string $aberto, string $vencimento, string $saldo, array $baixado): array
    {
        if ($contexto->banco === null) {
            return array();
        }
        $faixa = static fn (string $nome, string $quando): string =>
            'COUNT(IF(' . $aberto . ' AND ' . $quando . ', 1, NULL)) AS ' . $nome . 'Q,'
            . ' IFNULL(SUM(IF(' . $aberto . ' AND ' . $quando . ', IFNULL(' . $saldo . ', 0), 0)), 0) AS ' . $nome . 'S';
        $noMes = $baixado['baixa'] . ' AND ' . $baixado['dataDaBaixa'] . " >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $faixa('Vencidos', $vencimento . ' < CURDATE()') . ', '
            . $faixa('Hoje', $vencimento . ' = CURDATE()') . ', '
            . $faixa('Sete', $vencimento . ' > CURDATE() AND ' . $vencimento . ' <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)') . ', '
            . $faixa('Trinta', $vencimento . ' > CURDATE() AND ' . $vencimento . ' <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)') . ', '
            . 'COUNT(IF(' . $noMes . ', 1, NULL)) AS MesQ, IFNULL(SUM(IF(' . $noMes . ', IFNULL(' . $baixado['valorDaBaixa'] . ', 0), 0)), 0) AS MesS'
            . ' FROM ' . $tabela . ' WHERE ' . $recorte
        );
        $r = is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : array();
        $celula = static function (string $rotulo, string $nome, ?string $tom, ?string $aba) use ($r): array {
            $quantidade = (int) ($r[$nome . 'Q'] ?? 0);
            $celula = array('rotulo' => $rotulo, 'quantidade' => $quantidade, 'soma' => Titulos::valor($r[$nome . 'S'] ?? 0));
            if ($tom !== null && $quantidade > 0) {
                $celula['tom'] = $tom;
            }
            if ($aba !== null) {
                $celula['aba'] = $aba;
            }
            return $celula;
        };
        return array(
            $celula('Vencidos', 'Vencidos', 'perigo', 'vencidos'),
            $celula('Hoje', 'Hoje', 'atencao', $baixado['abaHoje'] ?? null),
            $celula('7 dias', 'Sete', null, null),
            $celula('30 dias', 'Trinta', null, null),
            $celula($baixado['rotulo'], 'Mes', 'sucesso', $baixado['aba']),
        );
    }
}
