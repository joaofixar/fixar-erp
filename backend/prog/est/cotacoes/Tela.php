<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Cotações de compra (est015 do Hardness), por enquanto só leitura: a lista, as canceladas por motivo
 * e os produtos cotados. No Hardness só abre pela faixa do S.R.M. (Cotação Compra, C029 170,
 * srm001/tab.php:44-46). "Prod. x Forn." está comentada na faixa (srm001/tab.php:172) e não migra;
 * "Por grupo" abre de uma cotação (est015/content.php:1388) e vem com a cotação (tickets 17 a 21).
 */
final class Tela extends Base
{
    public const ABAS = array('canceladas' => 'Canceladas', 'produtos' => 'Produtos');

    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Cotações';
    }

    public function titulo(): string
    {
        return 'Cotação de compra';
    }

    public function abasDaLista(): array
    {
        return self::ABAS;
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'canceladas' => Grade::canceladas($contexto),
            'produtos' => Grade::produtos($contexto),
            default => null,
        };
    }
}
