<?php

namespace Fx\Dominio\Comex;

use Fx\Framework\Contexto;

/**
 * A sequência das despesas do pacote (D192), da D.I. (T168) e da PO (T300): 1, 2, 3... dentro do pai, na coluna {tabela}_Ordem
 * (CAD017.php:13-30 e processarOrdemDespesa, IMP003.php:3360-3376).
 */
final class OrdemDasDespesas
{
    /** O lugar depois do último, sem contar o registro $id. */
    public static function proxima(Contexto $contexto, string $tabela, string $colunaDoPai, string $id): int
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT IFNULL(MAX({$tabela}_Ordem), 0) + 1 AS proxima FROM {$tabela} WHERE {$colunaDoPai} = (SELECT {$colunaDoPai} FROM {$tabela} WHERE {$tabela}_Id = ?) AND {$tabela}_Id <> ?",
            array($id, $id)
        );
        return max(1, (int) ($linhas[0]['proxima'] ?? 1));
    }

    /**
     * Os outros do pai em volta do registro $id, que fica no lugar $lugar (null: ele saiu). Lugar vazio ou além do
     * fim vira o último, para a sequência não ter buraco.
     *
     * @return list<string>
     */
    public static function renumerar(Contexto $contexto, string $tabela, string $colunaDoPai, string $pai, string $id, ?int $lugar): array
    {
        $outros = $contexto->banco?->consultar("SELECT {$tabela}_Id AS id FROM {$tabela} WHERE {$colunaDoPai} = ? AND {$tabela}_Id <> ? ORDER BY {$tabela}_Ordem", array($pai, $id));
        $outros = is_array($outros) ? $outros : array();
        $comandos = array();
        $fim = count($outros) + 1;
        if ($lugar !== null && ($lugar < 1 || $lugar > $fim)) {
            $lugar = $fim;
            $comandos[] = "UPDATE {$tabela} SET {$tabela}_Ordem = {$fim} WHERE {$tabela}_Id = '" . (int) $id . "'";
        }
        $ordem = 1;
        foreach ($outros as $linha) {
            if ($ordem === $lugar) {
                $ordem++;
            }
            $comandos[] = "UPDATE {$tabela} SET {$tabela}_Ordem = {$ordem} WHERE {$tabela}_Id = '" . (int) ($linha['id'] ?? 0) . "'";
            $ordem++;
        }
        return $comandos;
    }
}
