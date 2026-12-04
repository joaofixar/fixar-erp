<?php

namespace Fx\Framework\Grade;

use Fx\Framework\Definicao;

final class Celula
{
    public static function html(Definicao $definicao, array $linha, string $divId): array
    {
        $saida = array();
        foreach ($definicao->colunas as $coluna) {
            if (!is_array($coluna)) {
                continue;
            }
            $nome = isset($coluna['callback']) ? (string) $coluna['callback'] : '';
            if ($nome === '' || !isset($definicao->callbacks[$nome]) || !is_callable($definicao->callbacks[$nome])) {
                continue;
            }
            $saida[$nome] = (string) $definicao->callbacks[$nome]($linha, $divId);
        }
        return $saida;
    }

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
