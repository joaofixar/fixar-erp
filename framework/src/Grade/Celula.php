<?php

namespace Fx\Framework\Grade;

final class Celula
{
    /** O valor da coluna na linha; "expr as Apelido" é lido pelo apelido. Data ISO vira dd/mm/aaaa. */
    public static function texto(array $coluna, array $linha): string
    {
        $valor = trim((string) ($coluna['colunaValor'] ?? ''));
        $chaves = $valor !== '' ? array($valor) : array();
        if (preg_match('/\bas\s+(`?)([A-Za-z_][A-Za-z0-9_]*)\1\s*$/i', $valor, $encaixe)) {
            $chaves[] = $encaixe[2];
        }
        foreach ($chaves as $chave) {
            if (array_key_exists($chave, $linha)) {
                $texto = (string) $linha[$chave];
                return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $data) ? $data[3] . '/' . $data[2] . '/' . $data[1] : $texto;
            }
        }
        return '';
    }
}
