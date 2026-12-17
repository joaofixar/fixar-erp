<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

/** Leitura de campos por posição (1 = primeira coluna, como nos manuais dos bancos). */
final class Posicoes
{
    public static function texto(string $linha, int $de, int $ate): string
    {
        return trim(substr($linha, $de - 1, $ate - $de + 1));
    }

    /** Valor com 2 decimais implícitos; o que não é número vale 0. */
    public static function valor(string $linha, int $de, int $ate): float
    {
        $campo = self::texto($linha, $de, $ate);
        return ctype_digit($campo) ? round(((int) $campo) / 100, 2) : 0.0;
    }

    /** DDMMAA ou DDMMAAAA em Y-m-d; zeros, brancos e datas impossíveis viram ''. */
    public static function data(string $linha, int $de, int $ate): string
    {
        $campo = self::texto($linha, $de, $ate);
        if (!ctype_digit($campo) || (int) $campo === 0) {
            return '';
        }
        $dia = (int) substr($campo, 0, 2);
        $mes = (int) substr($campo, 2, 2);
        $ano = strlen($campo) === 6 ? 2000 + (int) substr($campo, 4, 2) : (int) substr($campo, 4, 4);
        return checkdate($mes, $dia, $ano) ? sprintf('%04d-%02d-%02d', $ano, $mes, $dia) : '';
    }

    public static function semZeros(string $campo): string
    {
        $limpo = ltrim(trim($campo), '0');
        return $limpo === '' && trim($campo) !== '' ? '0' : $limpo;
    }
}
