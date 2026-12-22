<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/** Os campos do SPED escritos como o Hardness (src/hardness3/bibliotecas/SPED/Fiscal/fiscal.php:195-372). */
final class Texto
{
    /** adicionarEspape: a letra sem acento => as letras que viram ela. */
    private const LETRAS = array(
        'A' => 'ÀÁÂÃÅĀĄĂ',
        'Ae' => 'ÄÆ',
        'C' => 'ÇĆČĈĊ',
        'D' => 'ĎĐÐ',
        'E' => 'ÈÉÊËĒĘĚĔĖ',
        'G' => 'ĜĞĠĢ',
        'H' => 'ĤĦ',
        'I' => 'ÌÍÎÏĪĨĬĮİ',
        'IJ' => 'Ĳ',
        'J' => 'Ĵ',
        'K' => 'ĶŁĽĹĻĿ',
        'N' => 'ÑŃŇŅŊ',
        'O' => 'ÒÓÔÕÖØŌŐŎ',
        'OE' => 'Œ',
        'R' => 'ŔŘŖ',
        'S' => 'ŚŠŞŜ',
        'T' => 'ŤŢŦÞ',
        'U' => 'ÙÚÛŪŮŰŬŨŲ',
        'Ue' => 'Ü',
        'W' => 'Ŵ',
        'Y' => 'ÝŶŸ',
        'Z' => 'ŹŽŻ',
        'a' => 'àáâãåāąă',
        'ae' => 'äæ',
        'c' => 'çćčĉċ',
        'd' => 'ďđð',
        'e' => 'èéêëēęěĕė',
        'g' => 'ĝğġģ',
        'h' => 'ĥħ',
        'i' => 'ìíîïīĩĭįı',
        'ij' => 'ĳ',
        'j' => 'ĵ',
        'k' => 'ķĸ',
        'l' => 'łľĺļŀ',
        'n' => 'ñńňņŉŋ',
        'o' => 'òóôõøōőŏ',
        'oe' => 'öœ',
        'r' => 'ŕřŗ',
        's' => 'š',
        'u' => 'ùúûūůűŭũų',
        'ue' => 'ü',
        'w' => 'ŵ',
        'y' => 'ýÿŷ',
        'z' => 'žżź',
        't' => 'þ',
        'ss' => 'ßſ',
    );
    /** O strtr do Hardness troca byte a byte: é daqui que o º sai A e o travessão sai AAa. */
    private const DE = 'ÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÐÑÒÓÔÕÖŒØŠÙÚÛÜÝŽÞàáâãäåæçèéêëìíîïðñòóôõö&œøšùúûüýžþºª&.$';
    private const PARA = 'AAAAAAACEEEEIIIIDNOOOOO   UUUUY  aaaaaaaceeeeiiii noooooE   uuuuy  BCED$';
    /** Os bytes 192 a 252 que sobram, como letras do Latin-1 (fiscal.php:290-341). */
    private const LATIN1 = array(
        'A' => array(192, 193, 194, 195, 196, 197, 198, 224, 225, 226, 227, 228, 229),
        'C' => array(199, 231),
        'E' => array(200, 201, 202, 203, 232, 233, 234, 235),
        'I' => array(204, 205, 206, 207, 236, 237, 238, 239),
        'O' => array(210, 211, 212, 213, 214, 242, 243, 244, 245, 246),
        'U' => array(217, 218, 219, 220, 249, 250, 251, 252),
    );

    /**
     * Nome, endereço e descrição (adicionarEspape). O símbolo fora da tabela sai como no Hardness (90° vira
     * 90A): trocar a descrição de um item já entregue exige o registro 0205.
     */
    public static function limpo(?string $texto): string
    {
        static $letras = null, $bytes = null;
        if ($letras === null) {
            $letras = $bytes = array();
            foreach (self::LETRAS as $letra => $acentuadas) {
                $letras += array_fill_keys(mb_str_split($acentuadas, 1, 'UTF-8'), $letra);
            }
            foreach (self::LATIN1 as $letra => $codigos) {
                $bytes += array_fill_keys(array_map('chr', $codigos), $letra);
            }
        }
        $texto = strtr(self::espacos($texto), $letras + array('&lt;' => '', '&gt;' => '', '&#039;' => '', '&amp;' => '', '&quot;' => '', '|' => ''));
        $texto = strtr(strtr($texto, self::DE, self::PARA), $bytes);
        return trim((string) preg_replace('~[^A-Za-z0-9 &()\[\]{}.,+_\-:/=%?;!@$"<>]~', '', $texto));
    }

    public static function espacos(?string $texto): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $texto));
    }

    /** removeChars: só letras e algarismos. */
    public static function codigo(?string $texto): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9]/', '', (string) $texto);
    }

    /** ddmmaaaa, de uma data aaaa-mm-dd. */
    public static function data(string $data): string
    {
        return implode('', array_reverse(explode('-', $data)));
    }

    public static function decimal(mixed $numero, int $casas): string
    {
        return number_format((float) $numero, $casas, ',', '');
    }

    /** @param list<?string> $campos */
    public static function registro(array $campos): string
    {
        // Barra ou quebra dentro do campo desalinharia o registro.
        return '|' . implode('|', array_map(static fn (?string $campo): string => str_replace(array('|', "\r", "\n"), array('', '', ' '), (string) $campo), $campos)) . '|';
    }
}
