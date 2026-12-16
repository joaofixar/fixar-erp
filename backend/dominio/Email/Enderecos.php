<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

/**
 * Os endereços de um campo como o cadastro os guarda: vários numa linha, com ; ou , e às vezes
 * "Nome <e-mail>". Só os válidos ficam, em minúsculas e sem repetir.
 */
final class Enderecos
{
    /** @return list<string> */
    public static function ler(string $campo): array
    {
        $saida = array();
        foreach (preg_split('/[;,\s]+(?=[^>]*(?:<|$))/', $campo) ?: array() as $parte) {
            if (preg_match('/<([^>]+)>/', $parte, $m) === 1) {
                $parte = $m[1];
            }
            $parte = strtolower(trim($parte, " \t\n\r\0\x0B\"'"));
            if (filter_var($parte, FILTER_VALIDATE_EMAIL)) {
                $saida[] = $parte;
            }
        }
        return array_values(array_unique($saida));
    }

    /**
     * @param list<string> ...$listas
     * @return list<string>
     */
    public static function juntar(array ...$listas): array
    {
        return array_values(array_unique(array_merge(...$listas)));
    }

    /**
     * Os endereços digitados que não valem, para a janela apontar no campo.
     *
     * @return list<string>
     */
    public static function invalidos(string $campo): array
    {
        $ruins = array();
        foreach (preg_split('/[;,]+/', $campo) ?: array() as $parte) {
            $parte = trim($parte);
            if ($parte === '') {
                continue;
            }
            if (self::ler($parte) === array()) {
                $ruins[] = $parte;
            }
        }
        return $ruins;
    }
}
