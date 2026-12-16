<?php

namespace Fx\Dominio\Acesso;

/**
 * O tipo comercial do usuário e a letra que o legado guarda em C007_Flag_Vendedor
 * (enum '', N, S, V, D, C, P). A letra P não tem uso conhecido no Hardness e é mantida como veio.
 */
final class Comercial
{
    public const VENDEDOR = 'vendedor';
    public const SUPERVISOR = 'supervisor';
    public const DIRETOR = 'diretor';
    public const COMPRADOR = 'comprador';
    public const P = 'p';

    /** @var array<string, string> letra do legado => tipo */
    public const DO_LEGADO = array(
        'V' => self::VENDEDOR,
        'S' => self::SUPERVISOR,
        'D' => self::DIRETOR,
        'C' => self::COMPRADOR,
        'P' => self::P,
    );

    /** O tipo pela letra; '' e N viram tipo vazio (usuário comum). */
    public static function tipo(string $letra): string
    {
        return self::DO_LEGADO[strtoupper(trim($letra))] ?? '';
    }

    /** A letra que o espelho grava. Tipo vazio vira N, como o cadastro do legado grava. */
    public static function letra(string $tipo): string
    {
        $letra = array_search($tipo, self::DO_LEGADO, true);
        return is_string($letra) ? $letra : 'N';
    }
}
