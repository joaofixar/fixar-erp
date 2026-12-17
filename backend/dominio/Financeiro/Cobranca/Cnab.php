<?php

namespace Fx\Dominio\Financeiro\Cobranca;

/**
 * Os campos de largura fixa do CNAB, como o prepararCampo dos layouts do legado
 * (bibliotecas/layouts_remessa, arquivos remessa_...php), para a remessa sair igual byte a byte.
 *
 * - num: só dígitos, zeros à esquerda; com decimais, o valor vai sem vírgula (1234,5 com 2 → 123450).
 * - alfa: corta no tamanho e completa com espaços à direita.
 * - data: Y-m-d vira DDMMAA (6) ou DDMMAAAA (8); vazio vira zeros.
 *
 * Onde o legado parava a tela com "Erro!! Campo...", aqui sai uma CampoGrande com o mesmo texto.
 */
final class Cnab
{
    public const LINHA = "\r\n";

    public static function num(string $campo, int $tamanho, int $decimais, string|int|float|null $valor): string
    {
        $texto = trim((string) $valor);
        if ($texto === '' || $texto === '0') {
            $texto = '0';
        }
        if (strlen($texto) > $tamanho - $decimais) {
            throw new CampoGrande('O campo ' . $campo . ' tem ' . strlen($texto) . ' caracteres (' . $texto . ') e cabe ' . ($tamanho - $decimais) . '.');
        }
        if ($decimais > 0) {
            $texto = number_format((float) $texto, $decimais, '', '');
        } elseif (str_contains($texto, '.')) {
            // O legado cortava aqui (substr até a posição 2, um engano); nada que vá num campo inteiro tem ponto.
            throw new CampoGrande('O campo ' . $campo . ' esperava um número inteiro e recebeu ' . $texto . '.');
        }
        return str_pad($texto, $tamanho, '0', STR_PAD_LEFT);
    }

    public static function alfa(int $tamanho, ?string $valor): string
    {
        return str_pad(substr(trim((string) $valor), 0, $tamanho), $tamanho, ' ', STR_PAD_RIGHT);
    }

    public static function data(string $campo, int $tamanho, ?string $valor): string
    {
        $texto = trim((string) $valor);
        if ($texto === '' || str_starts_with($texto, '0000-00-00')) {
            return str_repeat('0', $tamanho);
        }
        $partes = explode('-', substr($texto, 0, 10));
        if (count($partes) !== 3) {
            throw new CampoGrande('Data inválida no campo ' . $campo . ': ' . $texto);
        }
        [$ano, $mes, $dia] = $partes;
        $saida = $dia . $mes . ($tamanho === 6 ? substr($ano, -2) : $ano);
        if (strlen($saida) !== $tamanho) {
            throw new CampoGrande('O campo ' . $campo . ' deve ter ' . $tamanho . ' caracteres.');
        }
        return $saida;
    }

    /**
     * Texto do pagador sem acento nem símbolo, como gLimpaTexto(gLimpaAcentos(...)) do legado: translitera,
     * tira o que não está na lista do legado, troca & por &amp; e o que não for letra/número/espaço vira espaço.
     */
    public static function limpo(?string $texto): string
    {
        $texto = (string) $texto;
        if ($texto !== '' && !mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1');
        }
        $ascii = $texto === '' ? '' : (string) @iconv('UTF-8', 'ASCII//TRANSLIT', $texto);
        $permitidos = '&ABCDEFGHIJLKYMNOPQRSTUVXWZ 1234567890()[]{}.,+_-:/=%?;!@|$"';
        $saida = '';
        for ($i = 0, $n = strlen($ascii); $i < $n; $i++) {
            if (str_contains($permitidos, strtoupper($ascii[$i]))) {
                $saida .= $ascii[$i];
            }
        }
        $saida = str_replace('&', '&amp;', $saida);
        return (string) preg_replace('/[^a-z0-9 ]/imsu', ' ', $saida);
    }

    /** Só os dígitos (CPF, CNPJ, CEP). */
    public static function digitos(?string $texto): string
    {
        return str_replace(array('.', '-', '/', ' '), '', trim((string) $texto));
    }

    /** Juros de um dia em reais: % ao mês ÷ 30 sobre o valor (todos os layouts do legado). */
    public static function jurosDoDia(float $percentualMes, float $valor): float
    {
        return round((($percentualMes / 30) / 100) * $valor, 2);
    }
}
