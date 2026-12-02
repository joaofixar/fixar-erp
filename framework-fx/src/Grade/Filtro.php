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
            if (!is_array($filtro) || !self::campoAceito((string) $campo) || !array_key_exists($campo, $valores)) {
                continue;
            }
            $tipo = isset($filtro['tipo']) ? (string) $filtro['tipo'] : 'texto';
            $clausula = self::clausula((string) $campo, $tipo, $valores[$campo]);
            if ($clausula !== '') {
                $partes[] = $clausula;
            }
        }
        return implode(' AND ', $partes);
    }

    private static function campoAceito(string $campo): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $campo) === 1;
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
