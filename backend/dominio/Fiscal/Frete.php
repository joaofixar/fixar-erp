<?php

namespace Fx\Dominio\Fiscal;

/**
 * O frete estimado pela tabela da transportadora (D022), reescrito do VEN001::calcularFrete
 * (VEN001.php:14109-14178): o maior entre o percentual sobre o valor, o peso, a cubagem e o
 * mínimo; mais o pedágio por fração de cubagem, o ICMS do frete (dentro e fora do estado, como o
 * legado soma os dois) e o GRIS sobre o valor.
 */
final class Frete
{
    /** @param array<string, mixed> $dados total, peso, cubagem e as colunas D022_* */
    public static function calcular(array $dados): float
    {
        $total = (float) ($dados['total'] ?? 0);
        $peso = (float) ($dados['peso'] ?? 0);
        $cubagem = (float) ($dados['cubagem'] ?? 0);
        $porPeso = (float) ($dados['D022_Valor_Frete_Peso'] ?? 0);
        $porCubagem = (float) ($dados['D022_Valor_Frete_Cubagem'] ?? 0);
        $parcial = max(
            $total * (float) ($dados['D022_Taxa_Frete'] ?? 0) / 100,
            $peso * $porPeso,
            $cubagem * $porPeso * $porCubagem,
            (float) ($dados['D022_Valor_Frete_Minimo'] ?? 0),
        );
        $fracao = (float) ($dados['D022_Valor_Fracao_Pedagio'] ?? 0);
        $pedagio = $fracao > 0 ? ($cubagem * $porCubagem / $fracao) * (float) ($dados['D022_Valor_Taxa_Pedagio'] ?? 0) : 0.0;
        $icms = $parcial * ((float) ($dados['D022_Taxa_ICMS_Dentro_Estado'] ?? 0) + (float) ($dados['D022_Taxa_ICMS_Fora_Estado'] ?? 0)) / 100;
        $gris = $total * (float) ($dados['D022_Taxa_GRIS'] ?? 0) / 100;
        return round($parcial + $pedagio + $icms + $gris, 2);
    }
}
