<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

/** Como número e data aparecem no corpo do e-mail: o jeito brasileiro, como nas telas. */
final class Formato
{
    public static function moeda(mixed $valor): string
    {
        return 'R$ ' . self::numero($valor, 2);
    }

    public static function numero(mixed $valor, int $casas = 2): string
    {
        return number_format((float) $valor, $casas, ',', '.');
    }

    /** A quantidade sem zeros sobrando: 3, 2,5, 0,125. */
    public static function quantidade(mixed $valor): string
    {
        $texto = number_format((float) $valor, 4, ',', '.');
        return rtrim(rtrim($texto, '0'), ',');
    }

    /** 2026-12-16 (ou com hora) vira 16/12/2026; vazio ou zerado, ''. */
    public static function dia(string $valor): string
    {
        $valor = trim($valor);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $valor, $m) !== 1 || $m[1] === '0000') {
            return '';
        }
        return $m[3] . '/' . $m[2] . '/' . $m[1];
    }
}
