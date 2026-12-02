<?php

namespace Fx\Framework\Grade;

final class Csv
{
    public static function montar(array $colunas, array $linhas): string
    {
        $titulos = array();
        foreach ($colunas as $coluna) {
            if (!is_array($coluna)) {
                continue;
            }
            $titulos[] = self::celula((string) ($coluna['colunaTitulo'] ?? $coluna['colunaValor'] ?? ''));
        }
        $linhasCsv = array(implode(',', $titulos));
        foreach ($linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $celulas = array();
            foreach ($colunas as $coluna) {
                if (!is_array($coluna)) {
                    continue;
                }
                $chave = isset($coluna['colunaValor']) ? (string) $coluna['colunaValor'] : '';
                $valor = ($chave !== '' && array_key_exists($chave, $linha)) ? (string) $linha[$chave] : '';
                $celulas[] = self::celula($valor);
            }
            $linhasCsv[] = implode(',', $celulas);
        }
        return implode("\n", $linhasCsv);
    }

    public static function celula(string $valor): string
    {
        if (str_contains($valor, '"') || str_contains($valor, ',') || str_contains($valor, "\n")) {
            return '"' . str_replace('"', '""', $valor) . '"';
        }
        return $valor;
    }
}
