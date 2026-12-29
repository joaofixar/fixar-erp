<?php

namespace Fx\Framework\Formulario;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * Troca a declaração que o stub de gGeraSelect devolveu (array('fxOpcoes' => ...)) pelas opções lidas da base.
 */
final class Opcoes
{
    /**
     * @param array<string, array{coluna?: string, campo: string, opcoes?: \Closure}> $dependencias campo => filtra
     *        a coluna pelo valor de outro campo, ou pede as opções a 'opcoes' (valor do outro campo => valor => texto)
     */
    public static function resolver(?Conexao $banco, array $campos, array $valores, array $dependencias = array()): array
    {
        foreach ($campos as $id => $campo) {
            if (is_array($campo) && isset($dependencias[$id]['opcoes'])) {
                // No registro novo da lista filha, o pai está no campo oculto (Tela\Filha), não nos valores.
                $pai = $dependencias[$id]['campo'];
                $origem = $valores[$pai] ?? $campos[$pai]['value'] ?? '';
                $campos[$id]['select'] = array();
                foreach (($dependencias[$id]['opcoes'])(is_array($origem) ? '' : (string) $origem) as $valor => $texto) {
                    $campos[$id]['select'][] = array('title' => (string) $texto, 'value' => (string) $valor);
                }
                continue;
            }
            if (!is_array($campo) || !isset($campo['select']['fxOpcoes']) || !is_array($campo['select']['fxOpcoes'])) {
                continue;
            }
            $declarada = $campo['select']['fxOpcoes'];
            if (isset($dependencias[$id])) {
                $origem = $valores[$dependencias[$id]['campo']] ?? '';
                $declarada['extra'] = 'WHERE ' . $dependencias[$id]['coluna'] . ' = '
                    . Literal::texto(is_array($origem) ? '' : (string) $origem);
            }
            $campos[$id]['select'] = self::opcoes($banco, $declarada);
        }
        return $campos;
    }

    public static function sql(array $declarada): string
    {
        $tabela = (string) ($declarada['tabela'] ?? '');
        $id = (string) ($declarada['id'] ?? '');
        $textos = array_map('trim', explode(',', (string) ($declarada['texto'] ?? '')));
        $extra = trim((string) ($declarada['extra'] ?? ''));
        foreach (array_merge(array($tabela, $id), $textos) as $nome) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $nome) !== 1) {
                return '';
            }
        }
        // O extra vem do código do legado (WHERE/ORDER BY); uma instrução só.
        if (str_contains($extra, ';')) {
            return '';
        }
        $texto = count($textos) === 1 ? $textos[0] : "CONCAT_WS(' - ', " . implode(', ', $textos) . ')';
        $ordem = preg_match('/\bORDER\s+BY\b/i', $extra) === 1 ? '' : ' ORDER BY fx_texto';
        return 'SELECT ' . $id . ' AS fx_valor, ' . $texto . ' AS fx_texto FROM ' . $tabela
            . ($extra === '' ? '' : ' ' . $extra) . $ordem;
    }

    private static function opcoes(?Conexao $banco, array $declarada): array
    {
        $opcoes = empty($declarada['primeira']) ? array() : array(array('title' => '', 'value' => ''));
        $sql = self::sql($declarada);
        if ($banco === null || $sql === '') {
            return $opcoes;
        }
        $linhas = $banco->consultar($sql);
        if (!is_array($linhas)) {
            return $opcoes;
        }
        foreach ($linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $opcoes[] = array(
                'title' => (string) ($linha['fx_texto'] ?? ''),
                'value' => (string) ($linha['fx_valor'] ?? ''),
            );
        }
        return $opcoes;
    }
}
