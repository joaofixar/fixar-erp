<?php

namespace Fx\Prog\Est\Loja;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Loja (est003TabLoja e o histórico, src/hardness3/prog/est/est003/tab.php:132-179).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 110;
    }

    public function nome(): string
    {
        return 'Preços para Alterar';
    }

    public function titulo(): string
    {
        return 'Loja';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array(
            'reabastecimento' => 'Reabastecimento',
            'historico' => 'Histórico',
            'itens' => 'Itens',
        );
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::precos($contexto);
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'reabastecimento' => Grade::reabastecimento($contexto),
            'historico' => Grade::historico($contexto),
            'itens' => Grade::itens($contexto),
            default => null,
        };
    }
}
