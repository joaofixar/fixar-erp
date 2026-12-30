<?php

namespace Fx\Prog\Est\Emergencia;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens as DaCotacao;
use Fx\Prog\Est\Ordemprodutos\Itens as DaOrdem;

/**
 * O CFOP, as alíquotas e o total do que acabou de ser gerado do estoque ou da emergência. No Hardness é o JS que chama as
 * três etapas depois de gerar (est009/grid.php). Como lá, o item sem fiscal não desfaz a geração: volta no aviso.
 */
final class Fiscal
{
    /** @param array<int|string, list<string>> $geradas a cotação e os itens novos dela @return string o aviso, ou '' */
    public static function daCotacao(Contexto $contexto, array $geradas): string
    {
        return self::calcular($contexto, $geradas, DaCotacao::recalcular(...), DaCotacao::refazerCotacao(...));
    }

    /** @param array<int|string, list<string>> $geradas a ordem e os itens novos dela @return string o aviso, ou '' */
    public static function daOrdem(Contexto $contexto, array $geradas): string
    {
        return self::calcular($contexto, $geradas, DaOrdem::recalcular(...), DaOrdem::refazerOrdem(...));
    }

    /** @param array<int|string, list<string>> $geradas */
    private static function calcular(Contexto $contexto, array $geradas, \Closure $recalcular, \Closure $refazer): string
    {
        $erros = array();
        foreach ($geradas as $documento => $itens) {
            if ($recalcular($contexto, $itens)['ok']) {
                continue;
            }
            // O recálculo é tudo ou nada: um a um, só o item com erro fica sem fiscal.
            foreach ($itens as $item) {
                $resposta = $recalcular($contexto, array($item));
                if (!$resposta['ok']) {
                    $erros[] = (string) ($resposta['geral'] ?? '');
                }
            }
            foreach ($refazer((string) $documento) as $sql) {
                if ($contexto->banco?->executar($sql) === false) {
                    $erros[] = 'O total de ' . $documento . ' não foi calculado.';
                    break;
                }
            }
        }
        return $erros === array() ? '' : 'Gerado, mas falta o fiscal de parte dos itens. ' . implode(' ', array_unique($erros));
    }
}
