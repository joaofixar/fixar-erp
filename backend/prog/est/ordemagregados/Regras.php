<?php

namespace Fx\Prog\Est\Ordemagregados;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * O agregado é de um item de OC da empresa. O formulário só grava (form.php:3401-3424).
 * T225_Gravar_Totalizacao soma o T204 (scripts/sql/T225_Gravar_Totalizacao.sql:79) e a OC se
 * totaliza em seguida, como no incluir do item (EST016.php:2959-2963).
 */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar(
            'SELECT 1 FROM T204 JOIN T225 ON T225_Id = T204_T225_Id JOIN T224 ON T224_Id = T225_T224_Id'
            . ' WHERE T204_Id = ' . $id . ' AND T224_C004_Id = ' . $contexto->empresa
        ) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return self::totalizar($contexto, $id);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return self::totalizar($contexto, $id);
    }

    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return self::totalDoItem($contexto, (string) ($registro['T204_T225_Id'] ?? ''));
    }

    /** @return list<string> */
    private static function totalizar(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        $linhas = $contexto->banco?->consultar('SELECT T204_T225_Id FROM T204 WHERE T204_Id = ' . $id);
        return self::totalDoItem($contexto, is_array($linhas) ? (string) ($linhas[0]['T204_T225_Id'] ?? '') : '');
    }

    /** @return list<string> */
    private static function totalDoItem(Contexto $contexto, string $item): array
    {
        $linhas = ctype_digit($item) ? $contexto->banco?->consultar('SELECT T225_T224_Id FROM T225 WHERE T225_Id = ' . $item) : null;
        $ordem = is_array($linhas) ? (string) ($linhas[0]['T225_T224_Id'] ?? '') : '';
        return ctype_digit($ordem)
            ? array("CALL T225_Gravar_Totalizacao('" . $item . "')", "CALL T224_Gravar_Totalizacao_3('" . $ordem . "')")
            : array();
    }
}
