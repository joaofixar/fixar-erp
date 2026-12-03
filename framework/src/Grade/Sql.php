<?php

namespace Fx\Framework\Grade;

use Fx\Framework\Definicao;

final class Sql
{
    public static function montar(Definicao $definicao, string $where): string
    {
        $campos = array();
        foreach ($definicao->colunas as $coluna) {
            if (!is_array($coluna)) {
                continue;
            }
            $tipo = isset($coluna['colunaTipo']) ? (string) $coluna['colunaTipo'] : '';
            if ($tipo !== '' && $tipo !== 'banco') {
                continue;
            }
            $valor = isset($coluna['colunaValor']) ? trim((string) $coluna['colunaValor']) : '';
            if ($valor === '') {
                continue;
            }
            $campos[] = $valor;
        }
        $sql = 'SELECT ' . ($campos === array() ? '1' : implode(', ', $campos)) . ' FROM ' . $definicao->origem;
        // O legado marca as partes do extra com "-- WHERE", "-- GROUP BY": o comentário não pode receber o filtro.
        $extra = trim(preg_replace('/--[^\n]*/', '', $definicao->extra) ?? $definicao->extra);
        $where = trim($where);
        if ($extra === '' && $where === '') {
            return $sql;
        }
        if ($where === '') {
            return $sql . "\n" . $extra;
        }
        if ($extra === '') {
            return $sql . ' WHERE ' . $where;
        }
        // O extra da tela traz o GROUP BY no fim. O filtro entra antes dele.
        if (preg_match('/\b(GROUP\s+BY|ORDER\s+BY|HAVING|LIMIT)\b/i', $extra, $encaixe, PREG_OFFSET_CAPTURE)) {
            $posicao = $encaixe[0][1];
            $antes = rtrim(substr($extra, 0, $posicao));
            $depois = ltrim(substr($extra, $posicao));
            $meio = self::onde($antes, $where);
            return $sql . "\n" . $meio . "\n" . $depois;
        }
        return $sql . "\n" . self::onde($extra, $where);
    }

    private static function onde(string $antes, string $where): string
    {
        if (preg_match('/\bWHERE\b/i', $antes) === 1) {
            return $antes . ' AND ' . $where;
        }
        return ($antes === '' ? '' : $antes . "\n") . 'WHERE ' . $where;
    }

    public static function contagem(Definicao $definicao, string $where): string
    {
        $consulta = self::montar($definicao, $where);
        $interno = preg_replace('/^SELECT\s.+?\sFROM\s/s', 'SELECT 1 FROM ', $consulta, 1);
        return 'SELECT COUNT(*) FROM (' . $interno . ') fx_contagem';
    }

    public static function limite(string $sql, int $pagina, int $tamanho): string
    {
        $pagina = max(1, $pagina);
        $tamanho = max(1, $tamanho);
        $offset = ($pagina - 1) * $tamanho;
        return $sql . ' LIMIT ' . $offset . ', ' . $tamanho;
    }

    public static function visiveis(array $colunas): array
    {
        $visiveis = array();
        foreach ($colunas as $coluna) {
            if (!is_array($coluna)) {
                continue;
            }
            if (array_key_exists('colunaExibir', $coluna) && $coluna['colunaExibir'] === false) {
                continue;
            }
            $visiveis[] = $coluna;
        }
        return $visiveis;
    }
}
