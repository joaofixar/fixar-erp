<?php

namespace Fx\Framework\Grade;

use Fx\Framework\Definicao;

final class Sql
{
    /**
     * @param string $ordem "N ASC|DESC", de Sql::ordem: troca o ORDER BY do extra
     * @param list<string> $mais expressões que entram no fim do SELECT (os totais)
     */
    public static function montar(Definicao $definicao, string $where, string $ordem = '', array $mais = array()): string
    {
        $campos = array();
        foreach ($definicao->colunas as $coluna) {
            if (self::doSelect($coluna)) {
                $campos[] = trim((string) $coluna['colunaValor']);
            }
        }
        $campos = array_merge($campos, $mais);
        $sql = 'SELECT ' . ($campos === array() ? '1' : implode(', ', $campos)) . ' FROM ' . $definicao->origem;
        // O legado marca as partes do extra com "-- WHERE", "-- GROUP BY": o comentário não pode receber o filtro.
        $extra = trim(preg_replace('/--[^\n]*/', '', $definicao->extra) ?? $definicao->extra);
        if ($ordem !== '') {
            // Como o legado (interfaceUsuario.php:909-916): o último ORDER BY do extra dá lugar ao escolhido.
            $corte = strripos($extra, 'ORDER BY');
            $extra = ltrim(($corte === false ? $extra : rtrim(substr($extra, 0, $corte))) . "\nORDER BY " . $ordem);
        }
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
        // O extra da tela traz o GROUP BY no fim. O filtro entra antes dele, não no de uma subconsulta.
        if (preg_match('/\b(GROUP\s+BY|ORDER\s+BY|HAVING|LIMIT)\b/i', self::porFora($extra), $encaixe, PREG_OFFSET_CAPTURE)) {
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
        if (preg_match('/\bWHERE\b/i', self::porFora($antes)) === 1) {
            return $antes . ' AND ' . $where;
        }
        return ($antes === '' ? '' : $antes . "\n") . 'WHERE ' . $where;
    }

    /** O SQL com o que está entre aspas ou parênteses trocado por espaços, sem mudar as posições. */
    private static function porFora(string $sql): string
    {
        $texto = "'(?:[^'\\\\]++|\\\\.|'')*+'";
        return preg_replace_callback(
            "/{$texto}|(\\((?:[^()']++|{$texto}|(?1))*+\\))/s",
            static fn (array $parte): string => str_repeat(' ', strlen($parte[0])),
            $sql
        ) ?? $sql;
    }

    /** A coluna entra no SELECT: é do banco e tem valor. */
    public static function doSelect(mixed $coluna): bool
    {
        if (!is_array($coluna)) {
            return false;
        }
        $tipo = isset($coluna['colunaTipo']) ? (string) $coluna['colunaTipo'] : '';
        return ($tipo === '' || $tipo === 'banco') && trim((string) ($coluna['colunaValor'] ?? '')) !== '';
    }

    /** Como a coluna se chama no pedido e no contrato: o apelido de "expr as Apelido", ou a expressão. */
    public static function id(array $coluna): string
    {
        $id = (string) ($coluna['id'] ?? '');
        if ($id !== '') {
            return $id;
        }
        $valor = trim((string) ($coluna['colunaValor'] ?? ''));
        return preg_match('/\bas\s+`?([A-Za-z_][A-Za-z0-9_]*)`?\s*$/i', $valor, $apelido) === 1 ? $apelido[1] : $valor;
    }

    /** A expressão sem o "as Apelido", para usar fora do SELECT. */
    public static function expressao(array $coluna): string
    {
        $valor = trim((string) ($coluna['colunaValor'] ?? ''));
        return trim(preg_replace('/\s+as\s+`?[A-Za-z_][A-Za-z0-9_]*`?\s*$/i', '', $valor) ?? $valor);
    }

    /** A coluna ordena: está no SELECT e não diz colunaOrdenar => false. */
    public static function ordenavel(array $coluna): bool
    {
        return self::doSelect($coluna) && ($coluna['colunaOrdenar'] ?? true) !== false;
    }

    /**
     * O ORDER BY do pedido: "Id" ou "-Id" (decrescente), pelo id da coluna. A coluna vai pela posição
     * no SELECT, então nada do pedido entra no SQL. Coluna que não ordena: vazio (fica a ordem da tela).
     */
    public static function ordem(Definicao $definicao, string $pedido): string
    {
        $pedido = trim($pedido);
        $desc = str_starts_with($pedido, '-');
        $alvo = $desc ? substr($pedido, 1) : $pedido;
        if ($alvo === '') {
            return '';
        }
        $posicao = 0;
        foreach ($definicao->colunas as $coluna) {
            if (!self::doSelect($coluna)) {
                continue;
            }
            $posicao++;
            if (self::id($coluna) === $alvo) {
                return self::ordenavel($coluna) ? $posicao . ($desc ? ' DESC' : ' ASC') : '';
            }
        }
        return '';
    }

    /**
     * A coluna soma no rodapé. colunaTotal true ou 'S' soma, como no legado; false ou 'N' não.
     * Sem dizer, soma a coluna de valor (ADR 0049): número com casas decimais, que não chega já
     * formatada pelo banco (FORMAT). Percentual e alíquota, que não têm tipo número, ficam de fora.
     */
    public static function totaliza(array $coluna): bool
    {
        if (!self::doSelect($coluna)) {
            return false;
        }
        $total = $coluna['colunaTotal'] ?? null;
        if ($total !== null) {
            return $total === true || $total === 'S';
        }
        return ($coluna['tipo'] ?? '') === 'numero'
            && isset($coluna['colunaCasasDecimais'])
            && (int) $coluna['colunaCasasDecimais'] > 0
            && stripos(self::expressao($coluna), 'FORMAT(') === false;
    }

    /**
     * A soma das colunas de total, com o mesmo filtro e sem paginar. Vazio se nenhuma coluna soma.
     * As expressões vão no fim do SELECT com apelido próprio: o HAVING da tela continua lendo os dela.
     */
    public static function totais(Definicao $definicao, string $where): string
    {
        $mais = array();
        $somas = array();
        foreach ($definicao->colunas as $coluna) {
            if (is_array($coluna) && self::totaliza($coluna)) {
                $apelido = 'fx_total_' . count($mais);
                $mais[] = self::expressao($coluna) . ' AS ' . $apelido;
                $somas[] = 'SUM(' . $apelido . ') AS ' . $apelido;
            }
        }
        if ($mais === array()) {
            return '';
        }
        return 'SELECT ' . implode(', ', $somas) . ' FROM (' . self::montar($definicao, $where, '', $mais) . ') fx_totais';
    }

    public static function contagem(Definicao $definicao, string $where): string
    {
        $consulta = self::montar($definicao, $where);
        // O FROM da consulta, não o de uma subconsulta na lista de colunas.
        $interno = self::semColunas($consulta);
        return 'SELECT COUNT(*) FROM (' . $interno . ') fx_contagem';
    }

    /**
     * Quantas linhas há em cada valor de $coluna, com o mesmo filtro: fx_valor e fx_quantos.
     * '' se a coluna não for um identificador simples.
     */
    public static function contagemPor(Definicao $definicao, string $where, string $coluna): string
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $coluna) !== 1) {
            return '';
        }
        $interno = self::semColunas(self::montar($definicao, $where));
        if (!str_starts_with($interno, 'SELECT 1 ')) {
            return '';
        }
        $interno = 'SELECT ' . $coluna . ' AS fx_valor ' . substr($interno, strlen('SELECT 1 '));
        return 'SELECT fx_valor, COUNT(*) AS fx_quantos FROM (' . $interno . ') fx_contar GROUP BY fx_valor ORDER BY fx_quantos DESC';
    }

    /** Troca a lista de colunas por 1, a partir do FROM que está fora de parênteses e de aspas. */
    private static function semColunas(string $consulta): string
    {
        $profundidade = 0;
        $aspas = false;
        $tamanho = strlen($consulta);
        for ($i = 0; $i < $tamanho; $i++) {
            $caractere = $consulta[$i];
            if ($aspas) {
                if ($caractere === "'" && ($consulta[$i + 1] ?? '') === "'") {
                    $i++;
                    continue;
                }
                if ($caractere === "'") {
                    $aspas = false;
                }
                continue;
            }
            if ($caractere === "'") {
                $aspas = true;
                continue;
            }
            if ($caractere === '(') {
                $profundidade++;
                continue;
            }
            if ($caractere === ')') {
                $profundidade--;
                continue;
            }
            if ($profundidade === 0 && preg_match('/^FROM\s/i', substr($consulta, $i)) === 1) {
                return 'SELECT 1 ' . substr($consulta, $i);
            }
        }
        return $consulta;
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
