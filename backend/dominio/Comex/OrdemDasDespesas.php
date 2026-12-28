<?php

namespace Fx\Dominio\Comex;

use Fx\Framework\Contexto;

/**
 * A sequência das despesas do pacote (D192) e da D.I. (T168): 1, 2, 3... dentro do pai, na coluna {tabela}_Ordem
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
     * Os outros do pai em volta do registro $id, que fica no lugar $pular (0: ele saiu).
     *
     * @return list<string>
     */
    public static function renumerar(Contexto $contexto, string $tabela, string $colunaDoPai, string $pai, string $id, int $pular): array
    {
        $outros = $contexto->banco?->consultar("SELECT {$tabela}_Id AS id FROM {$tabela} WHERE {$colunaDoPai} = ? AND {$tabela}_Id <> ? ORDER BY {$tabela}_Ordem", array($pai, $id));
        $comandos = array();
        $ordem = 1;
        foreach (is_array($outros) ? $outros : array() as $linha) {
            if ($ordem === $pular) {
                $ordem++;
            }
            $comandos[] = "UPDATE {$tabela} SET {$tabela}_Ordem = {$ordem} WHERE {$tabela}_Id = '" . (int) ($linha['id'] ?? 0) . "'";
            $ordem++;
        }
        return $comandos;
    }
}
