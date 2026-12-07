<?php

namespace Fx\Framework\Grade;

use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Literal;

final class Filtro
{
    public static function where(Definicao $definicao, array $valores): string
    {
        $partes = array();
        foreach ($definicao->filtros as $campo => $filtro) {
            if (!is_array($filtro) || !array_key_exists($campo, $valores)) {
                continue;
            }
            $colunas = self::colunas((string) $campo);
            if ($colunas === array()) {
                continue;
            }
            $tipo = strtolower(isset($filtro['tipo']) ? (string) $filtro['tipo'] : 'texto');
            $clausulas = array();
            foreach ($colunas as $coluna) {
                $clausula = self::clausula($coluna, $tipo, $valores[$campo]);
                if ($clausula !== '') {
                    $clausulas[] = $clausula;
                }
            }
            if (count($clausulas) === 1) {
                $partes[] = $clausulas[0];
            } elseif ($clausulas !== array()) {
                // "D024_Nome_Empresa, D024_Nome_Fantasia": o valor pode estar em qualquer uma das colunas.
                $partes[] = '(' . implode(' OR ', $clausulas) . ')';
            }
        }
        return implode(' AND ', $partes);
    }

    /**
     * @return list<string> vazio se alguma coluna não for um identificador aceito
     */
    private static function colunas(string $campo): array
    {
        $colunas = array();
        foreach (explode(',', $campo) as $coluna) {
            $coluna = trim($coluna);
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $coluna) !== 1) {
                return array();
            }
            $colunas[] = $coluna;
        }
        return $colunas;
    }

    private static function clausula(string $campo, string $tipo, mixed $valor): string
    {
        if ($tipo === 'numero') {
            if (is_array($valor) || preg_match('/^-?\d+(\.\d+)?$/', trim((string) $valor)) !== 1) {
                return '';
            }
            return $campo . ' = ' . trim((string) $valor);
        }
        if ($tipo === 'data') {
            if (!is_array($valor)) {
                return '';
            }
            $lados = array();
            $inicio = self::dia($valor[0] ?? null);
            $fim = self::dia($valor[1] ?? null);
            if ($inicio !== null) {
                $lados[] = $campo . ' >= ' . Literal::texto($inicio);
            }
            if ($fim !== null) {
                $lados[] = $campo . ' <= ' . Literal::texto($fim);
            }
            return implode(' AND ', $lados);
        }
        if (is_array($valor)) {
            return '';
        }
        $texto = trim((string) $valor);
        if ($texto === '') {
            return '';
        }
        if ($tipo === 'select' || $tipo === 'busca') {
            return $campo . ' = ' . Literal::texto($texto);
        }
        return $campo . ' LIKE ' . Literal::contem($texto);
    }

    private static function dia(mixed $valor): ?string
    {
        if ($valor === null || is_array($valor)) {
            return null;
        }
        return Validacao::dataIso((string) $valor);
    }
}
