<?php

namespace Fx\Framework;

/**
 * A query string do pedido, lida como o legado manda (campo[0]=... vira lista).
 */
final class Consulta
{
    public static function valores(string $query): array
    {
        $saida = array();
        foreach (explode('&', $query) as $par) {
            if ($par === '') {
                continue;
            }
            $pedacos = explode('=', $par, 2);
            $chave = urldecode($pedacos[0]);
            $valor = urldecode(str_replace('+', ' ', $pedacos[1] ?? ''));
            if (preg_match('/^(.*)\[(\d+)\]$/', $chave, $encaixe)) {
                $base = $encaixe[1];
                if (!isset($saida[$base]) || !is_array($saida[$base])) {
                    $saida[$base] = array();
                }
                $saida[$base][(int) $encaixe[2]] = $valor;
                continue;
            }
            $saida[$chave] = $valor;
        }
        return $saida;
    }

    public static function valor(string $query, string $chave): string
    {
        $valor = self::valores($query)[$chave] ?? '';
        return is_array($valor) ? '' : (string) $valor;
    }

    /** Só os filtros que a grade declara. */
    public static function filtro(string $query, array $definidos): array
    {
        $bruto = self::valores($query);
        $filtro = array();
        foreach ($definidos as $campo => $filtroDefinido) {
            $chave = (string) $campo;
            if (is_array($filtroDefinido) && array_key_exists($chave, $bruto)) {
                $filtro[$chave] = $bruto[$chave];
            }
        }
        // A busca rápida (Grade\Filtro::BUSCA) procura nas colunas dos filtros rápidos.
        if (isset($bruto[\Fx\Framework\Grade\Filtro::BUSCA]) && is_string($bruto[\Fx\Framework\Grade\Filtro::BUSCA]) && $definidos !== array()) {
            $filtro[\Fx\Framework\Grade\Filtro::BUSCA] = $bruto[\Fx\Framework\Grade\Filtro::BUSCA];
        }
        return $filtro;
    }

    /** O pedido trouxe algum filtro da grade (e não só paginação)? */
    public static function veioFiltro(string $query, array $definidos): bool
    {
        foreach (explode('&', $query) as $par) {
            if ($par === '') {
                continue;
            }
            $nome = rawurldecode(explode('=', $par, 2)[0]);
            $nome = preg_replace('/\[[^\]]*\]$/', '', $nome) ?? $nome;
            if (isset($definidos[$nome]) || ($nome === \Fx\Framework\Grade\Filtro::BUSCA && $definidos !== array())) {
                return true;
            }
        }
        return false;
    }
}
