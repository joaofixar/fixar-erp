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
     * As colunas do campo, separadas pela vírgula de fora dos parênteses e das aspas; [[VIRGULA]] (do legado)
     * é vírgula dentro da expressão. O campo vem da definição da tela, nunca do pedido: a expressão
     * (subconsulta, função) entra, mas sem ; nem comentário.
     *
     * @return list<string> vazio se alguma coluna não for aceita
     */
    private static function colunas(string $campo): array
    {
        $campo = str_ireplace('[[VIRGULA]]', ',', $campo);
        if (preg_match('/;|--|\/\*|#/', $campo) === 1) {
            return array();
        }
        $colunas = array();
        $atual = '';
        $nivel = 0;
        $aspa = '';
        foreach (str_split($campo) as $letra) {
            if ($aspa !== '') {
                $aspa = $letra === $aspa ? '' : $aspa;
            } elseif ($letra === "'" || $letra === '"') {
                $aspa = $letra;
            } elseif ($letra === '(') {
                $nivel++;
            } elseif ($letra === ')') {
                $nivel--;
            } elseif ($letra === ',' && $nivel === 0) {
                $colunas[] = trim($atual);
                $atual = '';
                continue;
            }
            $atual .= $letra;
        }
        $colunas[] = trim($atual);
        foreach ($colunas as $coluna) {
            $simples = preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $coluna) === 1;
            if (!$simples && ($nivel !== 0 || $aspa !== '' || !str_contains($coluna, '('))) {
                return array();
            }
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
