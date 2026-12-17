<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Contexto;

/**
 * totalizarNotaEntrada (est004/form_func-ajax.php:159) num comando só, sem o lote em cache:
 * a totalização da nota e a de cada item. O custo e a OC ligada seguem o Calcular (EST004.php:106).
 */
final class Totais
{
    /** @return array{ok: bool, geral?: string} */
    public static function totalizar(Contexto $contexto, string $id): array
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
        $itens = $contexto->banco?->consultar('SELECT T014_Id, T014_T225_Id FROM T014 WHERE T014_T013_Id = ' . $id);
        $sql = array("CALL T013_Gravar_Totalizacao('" . $id . "')");
        foreach (is_array($itens) ? $itens : array() as $item) {
            $itemId = (int) ($item['T014_Id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }
            $sql[] = "CALL T014_Gravar_Totalizacao('" . $itemId . "')";
            $sql[] = "CALL T014_Gravar_Totalizacao_Custo('" . $itemId . "')";
            if ((int) ($item['T014_T225_Id'] ?? 0) > 0) {
                $sql[] = "CALL T225_Gravar_Totalizacao('" . (int) $item['T014_T225_Id'] . "')";
            }
        }
        return Nota::gravar($contexto, $sql);
    }
}
