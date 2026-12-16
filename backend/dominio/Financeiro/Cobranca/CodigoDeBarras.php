<?php

namespace Fx\Dominio\Financeiro\Cobranca;

/**
 * Código de barras (44 dígitos) e linha digitável (47) do boleto, no padrão FEBRABAN.
 *
 * Barras: banco(3) moeda(1) DV(1) fator(4) valor(10) campo livre(25). O campo livre é de cada banco
 * (Bancos\*). O fator de vencimento conta dias desde 07/10/1997 e reiniciou em 22/02/2025 em 1000
 * (b033_fator_vencimento, funcoes_033.php:179).
 */
final class CodigoDeBarras
{
    public const MOEDA_REAL = '9';

    /** O fator de vencimento de uma data Y-m-d. */
    public static function fator(string $vencimento): string
    {
        $dia = new \DateTimeImmutable($vencimento . ' 00:00:00', new \DateTimeZone('UTC'));
        $virada = new \DateTimeImmutable('2025-02-22 00:00:00', new \DateTimeZone('UTC'));
        if ($dia < $virada) {
            $base = new \DateTimeImmutable('1997-10-07 00:00:00', new \DateTimeZone('UTC'));
            $fator = (int) $base->diff($dia)->days;
        } else {
            $fator = 1000 + (int) $virada->diff($dia)->days;
        }
        return str_pad((string) $fator, 4, '0', STR_PAD_LEFT);
    }

    /** O valor em centavos, 10 dígitos. */
    public static function valor(float $valor): string
    {
        return str_pad((string) (int) round($valor * 100), 10, '0', STR_PAD_LEFT);
    }

    /** Monta os 44 dígitos a partir do banco, vencimento (Y-m-d), valor e campo livre (25). */
    public static function barras(string $banco, string $vencimento, float $valor, string $campoLivre): string
    {
        if (strlen($campoLivre) !== 25 || !ctype_digit($campoLivre)) {
            throw new \InvalidArgumentException('Campo livre do boleto precisa ter 25 dígitos: ' . $campoLivre);
        }
        $sem = $banco . self::MOEDA_REAL . self::fator($vencimento) . self::valor($valor) . $campoLivre;
        $dv = Digitos::digitoDoCodigoDeBarras($sem);
        return substr($sem, 0, 4) . $dv . substr($sem, 4);
    }

    /** A linha digitável ("00190.00009 01234.567890 12345.678901 2 99990000010000") das barras. */
    public static function linhaDigitavel(string $barras): string
    {
        $livre = substr($barras, 19, 25);
        $campo1 = substr($barras, 0, 4) . substr($livre, 0, 5);
        $campo1 .= Digitos::modulo10($campo1);
        $campo2 = substr($livre, 5, 10);
        $campo2 .= Digitos::modulo10($campo2);
        $campo3 = substr($livre, 15, 10);
        $campo3 .= Digitos::modulo10($campo3);
        return substr($campo1, 0, 5) . '.' . substr($campo1, 5) . ' '
            . substr($campo2, 0, 5) . '.' . substr($campo2, 5) . ' '
            . substr($campo3, 0, 5) . '.' . substr($campo3, 5) . ' '
            . $barras[4] . ' ' . substr($barras, 5, 14);
    }

    /** Volta das barras: vencimento (Y-m-d, ou '' sem fator) e valor. Serve à conferência da linha. */
    public static function ler(string $barras): array
    {
        $fator = (int) substr($barras, 5, 4);
        $valor = (int) substr($barras, 9, 10) / 100;
        return array('fator' => $fator, 'valor' => $valor, 'livre' => substr($barras, 19, 25));
    }
}
