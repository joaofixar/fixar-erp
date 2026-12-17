<?php

declare(strict_types=1);

namespace Fx\Dominio\Fiscal\Oficial;

use Fx\Framework\Banco\Conexao;

/**
 * Confere o cadastro de hoje (tabelas do Hardness) contra o modelo novo: NCM dos produtos ativos
 * que não existe na tabela oficial vigente (a Sefaz rejeita), alíquota interestadual da D053
 * diferente da do Senado, IPI da D149 diferente da TIPI e CEST da D149 que não existe para a NCM.
 * Só lê. Cada assunto volta com o total e até 40 linhas.
 */
final class Conferencia
{
    private const LIMITE = 40;

    /** @return list<array{titulo: string, total: int, linhas: list<string>}> */
    public static function tudo(Conexao $banco, int $empresa): array
    {
        return array(self::ncm($banco), self::interestaduais($banco, $empresa), self::ipi($banco, $empresa), self::cest($banco, $empresa));
    }

    /** @return array{titulo: string, total: int, linhas: list<string>} */
    public static function ncm(Conexao $banco): array
    {
        $titulo = 'NCM dos produtos ativos fora da tabela oficial vigente';
        if (!self::tem($banco, 'fx_fis_ncm')) {
            return self::vazio($titulo, 'ncm');
        }
        $linhas = $banco->consultar(
            "SELECT REPLACE(REPLACE(D005_Classificacao_Fiscal, '.', ''), ' ', '') AS ncm, COUNT(*) AS produtos"
            . " FROM D001 JOIN D005 ON D005_Id = D001_D005_Id WHERE IFNULL(D001_Flag_Ativo, 'S') <> 'N'"
            . " GROUP BY ncm HAVING ncm NOT IN (SELECT codigo FROM fx_fis_ncm WHERE fim IS NULL AND LENGTH(codigo) = 8)"
            . ' ORDER BY produtos DESC, ncm'
        );
        return self::secao($titulo, $linhas, static fn (array $l): string => self::ncmComPontos((string) $l['ncm']) . ' em ' . $l['produtos'] . ' produto(s)');
    }

    /** @return array{titulo: string, total: int, linhas: list<string>} */
    public static function interestaduais(Conexao $banco, int $empresa): array
    {
        $titulo = 'ICMS interestadual do contribuinte (D053) diferente da Resolução do Senado';
        if (!self::tem($banco, 'fx_fis_icms_uf')) {
            return self::vazio($titulo, 'interestaduais');
        }
        $linhas = $banco->consultar(
            "SELECT COALESCE(NULLIF(D053_UF, ''), D018_UF) AS uf, D053_Aliquota_ICMS_2 AS hoje, D053_Aliquota_ICMS_Importado_2 AS hoje_importado,"
            . ' o.aliquota, o.aliquota_importado, C004_Uf'
            . ' FROM D053 JOIN C004 ON C004_Id = D053_C004_Id LEFT JOIN D018 ON D018_Id = D053_D018_Id'
            . " JOIN fx_fis_icms_uf o ON o.empresa = 0 AND o.fim IS NULL AND o.uf_origem = C004_Uf AND o.uf_destino = COALESCE(NULLIF(D053_UF, ''), D018_UF)"
            . ' WHERE D053_C004_Id = ? AND (ROUND(D053_Aliquota_ICMS_2, 2) <> ROUND(o.aliquota, 2)'
            . " OR (IFNULL(D053_Aliquota_ICMS_Importado_2, 0) > 0 AND ROUND(D053_Aliquota_ICMS_Importado_2, 2) <> ROUND(o.aliquota_importado, 2)))"
            . ' ORDER BY uf',
            array($empresa)
        );
        return self::secao($titulo, $linhas, static fn (array $l): string => $l['C004_Uf'] . '→' . $l['uf'] . ': D053 ' . self::pct($l['hoje'])
            . ' (importado ' . self::pct($l['hoje_importado']) . '), Senado ' . self::pct($l['aliquota']) . ' (importado ' . self::pct($l['aliquota_importado']) . ')');
    }

    /** @return array{titulo: string, total: int, linhas: list<string>} */
    public static function ipi(Conexao $banco, int $empresa): array
    {
        $titulo = 'IPI da NCM na empresa (D149) diferente da TIPI';
        if (!self::tem($banco, 'fx_fis_tipi')) {
            return self::vazio($titulo, 'tipi');
        }
        $linhas = $banco->consultar(
            "SELECT REPLACE(REPLACE(D005_Classificacao_Fiscal, '.', ''), ' ', '') AS ncm, D149_Aliquota_IPI AS hoje, t.aliquota"
            . ' FROM D149 JOIN D005 ON D005_Id = D149_D005_Id'
            . " JOIN fx_fis_tipi t ON t.fim IS NULL AND t.ex = '' AND t.ncm = REPLACE(REPLACE(D005_Classificacao_Fiscal, '.', ''), ' ', '')"
            . ' WHERE D149_C004_Id = ? AND D149_D005_Id IN (SELECT D001_D005_Id FROM D001 WHERE IFNULL(D001_Flag_Ativo, \'S\') <> \'N\')'
            . " AND IF(t.aliquota = 'NT', IFNULL(D149_Aliquota_IPI, 0) > 0, ROUND(IFNULL(D149_Aliquota_IPI, 0), 2) <> ROUND(t.aliquota, 2))"
            . ' ORDER BY ncm',
            array($empresa)
        );
        return self::secao($titulo, $linhas, static fn (array $l): string => self::ncmComPontos((string) $l['ncm']) . ': D149 ' . self::pct($l['hoje'])
            . ', TIPI ' . ($l['aliquota'] === 'NT' ? 'NT' : self::pct($l['aliquota'])));
    }

    /** @return array{titulo: string, total: int, linhas: list<string>} */
    public static function cest(Conexao $banco, int $empresa): array
    {
        $titulo = 'CEST da NCM na empresa (D149) que não existe para a NCM';
        if (!self::tem($banco, 'fx_fis_cest')) {
            return self::vazio($titulo, 'cest');
        }
        // O CEST vale para a NCM inteira ou para a posição (prefixo) listada no convênio.
        $linhas = $banco->consultar(
            "SELECT REPLACE(REPLACE(D005_Classificacao_Fiscal, '.', ''), ' ', '') AS ncm, REPLACE(REPLACE(D149_Codigo_CEST, '.', ''), ' ', '') AS cest"
            . ' FROM D149 JOIN D005 ON D005_Id = D149_D005_Id'
            . " WHERE D149_C004_Id = ? AND TRIM(IFNULL(D149_Codigo_CEST, '')) <> ''"
            . ' AND D149_D005_Id IN (SELECT D001_D005_Id FROM D001 WHERE IFNULL(D001_Flag_Ativo, \'S\') <> \'N\')'
            . ' AND NOT EXISTS (SELECT 1 FROM fx_fis_cest c WHERE c.fim IS NULL'
            . "   AND c.cest = REPLACE(REPLACE(D149_Codigo_CEST, '.', ''), ' ', '')"
            . "   AND REPLACE(REPLACE(D005_Classificacao_Fiscal, '.', ''), ' ', '') LIKE CONCAT(c.ncm, '%'))"
            . ' ORDER BY ncm',
            array($empresa)
        );
        return self::secao($titulo, $linhas, static fn (array $l): string => self::ncmComPontos((string) $l['ncm']) . ': CEST ' . $l['cest']);
    }

    private static function tem(Conexao $banco, string $tabela): bool
    {
        $linhas = $banco->consultar('SELECT 1 AS tem FROM ' . $tabela . ' WHERE fim IS NULL LIMIT 1');
        return is_array($linhas) && $linhas !== array();
    }

    /** @return array{titulo: string, total: int, linhas: list<string>} */
    private static function vazio(string $titulo, string $fonte): array
    {
        return array('titulo' => $titulo, 'total' => 0, 'linhas' => array('não conferido: importe antes a fonte "' . $fonte . '"'));
    }

    /**
     * @param list<array<string, mixed>>|false $linhas
     * @param callable(array<string, mixed>): string $texto
     * @return array{titulo: string, total: int, linhas: list<string>}
     */
    private static function secao(string $titulo, array|false $linhas, callable $texto): array
    {
        if ($linhas === false) {
            return array('titulo' => $titulo, 'total' => 0, 'linhas' => array('a consulta falhou'));
        }
        return array('titulo' => $titulo, 'total' => count($linhas), 'linhas' => array_map($texto, array_slice(array_values($linhas), 0, self::LIMITE)));
    }

    private static function pct(mixed $valor): string
    {
        return number_format((float) $valor, 2, ',', '') . '%';
    }

    private static function ncmComPontos(string $ncm): string
    {
        return strlen($ncm) === 8 ? substr($ncm, 0, 4) . '.' . substr($ncm, 4, 2) . '.' . substr($ncm, 6, 2) : ($ncm === '' ? '(vazia)' : $ncm);
    }
}
