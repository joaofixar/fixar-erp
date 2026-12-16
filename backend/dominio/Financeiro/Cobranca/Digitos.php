<?php

namespace Fx\Dominio\Financeiro\Cobranca;

/**
 * Os dígitos verificadores do boleto (módulo 10 e módulo 11 da FEBRABAN), como as funções
 * b001_/b033_/b341_modulo_10 e _11 do legado (hardness/boleto/include/funcoes_*.php).
 */
final class Digitos
{
    /** Módulo 10: pesos 2 e 1 da direita para a esquerda, somando os algarismos de cada produto. */
    public static function modulo10(string $numero): int
    {
        $soma = 0;
        $peso = 2;
        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $produto = (int) $numero[$i] * $peso;
            $soma += intdiv($produto, 10) + $produto % 10;
            $peso = $peso === 2 ? 1 : 2;
        }
        $resto = $soma % 10;
        return $resto === 0 ? 0 : 10 - $resto;
    }

    /** A soma ponderada do módulo 11: pesos 2..$base da direita para a esquerda. */
    public static function soma11(string $numero, int $base = 9): int
    {
        $soma = 0;
        $peso = 2;
        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $soma += (int) $numero[$i] * $peso;
            $peso = $peso === $base ? 2 : $peso + 1;
        }
        return $soma;
    }

    /** O resto da soma ponderada por 11. */
    public static function resto11(string $numero, int $base = 9): int
    {
        return self::soma11($numero, $base) % 11;
    }

    /**
     * O dígito do código de barras (posição 5): 11 − resto; 0, 10 e 11 viram 1. É o mesmo nos três
     * bancos (b001_modulo_11 com 43 dígitos, b033_ e b341_digitoVerificador_barra).
     */
    public static function digitoDoCodigoDeBarras(string $numero43): int
    {
        $digito = 11 - self::resto11($numero43);
        return ($digito === 0 || $digito > 9) ? 1 : $digito;
    }
}
