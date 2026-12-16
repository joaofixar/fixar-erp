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
