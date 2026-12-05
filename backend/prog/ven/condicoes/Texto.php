<?php

namespace Fx\Prog\Ven\Condicoes;

/**
 * O texto da faixa, no formato da operação: condições separadas por " - ",
 * e os prazos de uma condição por "/". "30/45/60" são três parcelas; "15 - 21"
 * são duas condições. docs/adr/0021.
 */
final class Texto
{
    /**
     * @return list<array{ordem: int, prazos: string}>|null null = o texto não cabe no formato
     */
    public static function partir(string $texto): ?array
    {
        $texto = trim($texto);
        if ($texto === '') {
            return null;
        }
        $partes = preg_split('/\s+-\s+/', $texto);
        if (!is_array($partes) || $partes === array()) {
            return null;
        }
        $condicoes = array();
        foreach ($partes as $indice => $parte) {
            $prazos = trim($parte);
            if (preg_match('/^\d+(?:\/\d+)*$/', $prazos) !== 1) {
                return null;
            }
            $condicoes[] = array('ordem' => $indice + 1, 'prazos' => $prazos);
        }
        return $condicoes;
    }
}
