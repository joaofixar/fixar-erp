<?php

namespace Fx\Prog\Ven\Condicoes;

/**
 * A SIMULAÇÃO do painel da faixa: cada condição ("30/60/90") aplicada a um valor, com o valor da
 * parcela, os vencimentos a partir de hoje e o prazo médio. A última parcela leva o centavo que
 * sobra da divisão, como no recalcular das parcelas do documento.
 */
final class Simulacao
{
    /**
     * @param list<string> $condicoes
     * @param string $valor "9.000,00"
     * @return array{id: string, titulo: string, colunas: list<array{rotulo: string, numero?: bool}>, linhas: list<list<string>>}
     */
    public static function tabela(array $condicoes, string $valor, ?\DateTimeImmutable $hoje = null): array
    {
        $hoje ??= new \DateTimeImmutable('today');
        $total = (float) str_replace(array('.', ','), array('', '.'), $valor);
        $linhas = array();
        foreach ($condicoes as $prazos) {
            $dias = array_map('intval', array_filter(explode('/', $prazos), static fn (string $d): bool => $d !== ''));
            $n = count($dias);
            if ($n === 0) {
                continue;
            }
            $parcela = floor($total / $n * 100) / 100;
            $ultima = round($total - $parcela * ($n - 1), 2);
            $vencimentos = array_map(static fn (int $d): string => $hoje->modify('+' . $d . ' days')->format('d/m'), $dias);
            $linhas[] = array(
                $prazos,
                (string) $n,
                self::moeda($parcela) . ($ultima !== $parcela ? ' (última ' . self::moeda($ultima) . ')' : ''),
                implode(' · ', $vencimentos),
                (string) round(array_sum($dias) / $n) . ' dias',
            );
        }
        return array(
            'id' => 'simulacao',
            'titulo' => 'Simulação · ' . $valor,
            'colunas' => array(
                array('rotulo' => 'Condição'),
                array('rotulo' => 'Parcelas', 'numero' => true),
                array('rotulo' => 'Valor da parcela', 'numero' => true),
                array('rotulo' => 'Vencimentos'),
                array('rotulo' => 'Prazo médio', 'numero' => true),
            ),
            'linhas' => $linhas,
        );
    }

    private static function moeda(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }
}
