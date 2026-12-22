<?php

namespace Fx\Framework\Grade;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;

/**
 * Acha um registro pela própria grade, com o recorte dela: a empresa, a fila, a carteira do vendedor.
 * O Ir para (Rota\Ir, ADR 0048) usa para não abrir o que a lista não mostraria.
 */
final class Procura
{
    /**
     * A chave (coluna chavePrimaria) da primeira linha da grade em que $expressao vale $valor.
     * $expressao vazia compara a própria chave. null: nenhuma linha, a grade não tem chave, ou a base falhou.
     */
    public static function chave(Contexto $contexto, Definicao $grade, string $valor, string $expressao = ''): ?string
    {
        $coluna = self::colunaDaChave($grade);
        if ($coluna === null || $contexto->banco === null || trim($valor) === '') {
            return null;
        }
        $comparada = $expressao !== '' ? $expressao : Sql::expressao($coluna);
        $where = implode(' AND ', array_filter(
            array($grade->vinculo, $comparada . ' = ' . Literal::texto(trim($valor))),
            static fn (string $parte): bool => $parte !== ''
        ));
        $linhas = $contexto->banco->consultar(Sql::limite(Sql::montar($grade, $where), 1, 1));
        if (!is_array($linhas) || !isset($linhas[0]) || !is_array($linhas[0])) {
            return null;
        }
        $chave = $linhas[0][Sql::id($coluna)] ?? null;
        return $chave === null || (string) $chave === '' ? null : (string) $chave;
    }

    /**
     * A linha inteira da grade cuja chave é $chave, com o recorte dela. O inspetor da tela sem
     * formulário (só lista) mostra o que a linha já traz. null: nenhuma linha ou a base falhou.
     *
     * @return array<string, mixed>|null
     */
    public static function linha(Contexto $contexto, Definicao $grade, string $chave): ?array
    {
        $coluna = self::colunaDaChave($grade);
        if ($coluna === null || $contexto->banco === null || trim($chave) === '') {
            return null;
        }
        $where = implode(' AND ', array_filter(
            array($grade->vinculo, Sql::expressao($coluna) . ' = ' . Literal::texto(trim($chave))),
            static fn (string $parte): bool => $parte !== ''
        ));
        $linhas = $contexto->banco->consultar(Sql::limite(Sql::montar($grade, $where), 1, 1));
        return is_array($linhas) && isset($linhas[0]) && is_array($linhas[0]) ? $linhas[0] : null;
    }

    /** A chave é uma conta ("expr as Chave"): a linha é uma soma, não um registro que se ache de novo. */
    public static function chaveCalculada(Definicao $grade): bool
    {
        $coluna = self::colunaDaChave($grade);
        return $coluna !== null && Sql::expressao($coluna) !== trim((string) $coluna['colunaValor']);
    }

    /** @return array<string, mixed>|null */
    private static function colunaDaChave(Definicao $grade): ?array
    {
        foreach ($grade->colunas as $coluna) {
            if (is_array($coluna) && !empty($coluna['chavePrimaria']) && Sql::doSelect($coluna)) {
                return $coluna;
            }
        }
        return null;
    }
}
