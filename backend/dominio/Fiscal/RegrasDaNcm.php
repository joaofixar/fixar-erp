<?php

namespace Fx\Dominio\Fiscal;

/**
 * As exceções por UF escritas no texto livre da NCM (D149_Regras_MVA), como "MVA SP 40" ou
 * "ICM XX 12,5": prefixo, UF (ou XX para todas) e o valor. É a leitura que o retornaAliquotas
 * do legado repete para cada prefixo (VEN001.php:10891-11117), com a mesma expressão regular.
 *
 * A UF do cliente tem preferência; sem ela vale a XX. Valor vazio ou zero não troca nada, e a
 * UF que aparece sem valor não cai na XX (o legado para na primeira que acha). A UF escrita em
 * minúsculas vale (o legado a ignorava).
 */
final class RegrasDaNcm
{
    /**
     * @param list<string> $prefixos os nomes aceitos para a regra, como array('MVA', 'MVAA')
     * @return float|null o valor da regra, ou null quando nada vale para a UF
     */
    public static function valor(string $regras, array $prefixos, string $uf): ?float
    {
        if (trim($regras) === '' || $prefixos === array()) {
            return null;
        }
        $nomes = implode('|', array_map(static fn (string $p): string => preg_quote($p, '/'), $prefixos));
        // A mesma expressão do legado: o [^[0-9]]? exige um separador que não seja dígito entre
        // a UF e o valor (espaço, igual, dois-pontos).
        if (preg_match_all('/(' . $nomes . ') +([a-z]{2}) *[^[0-9]]? *(([0-9]|\,|\.)+)( |\n|\r|)/ims', $regras, $achados) < 1) {
            return null;
        }
        $ufs = array_map('strtoupper', $achados[2]);
        $valores = $achados[3];
        if (in_array($uf, $ufs, true)) {
            $posicao = array_search($uf, $ufs, true);
        } elseif (in_array('XX', $ufs, true)) {
            $posicao = array_search('XX', $ufs, true);
        } else {
            return null;
        }
        $valor = (string) ($valores[$posicao] ?? '');
        if ($valor === '' || $valor === '0') {
            return null;
        }
        return (float) str_replace(',', '.', $valor);
    }
}
