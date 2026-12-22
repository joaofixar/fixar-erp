<?php

namespace Fx\Prog\Rel\Resumovendedor;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Prog\Rel\Relatorio;

/**
 * Relatório Resumo do vendedor (prog/rel/ven/grid.php:2370, C029 177). Só leitura.
 */
final class Tela extends Relatorio
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:47.
        return 177;
    }

    public function nome(): string
    {
        return 'Meses';
    }

    public function titulo(): string
    {
        return 'Resumo do vendedor';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array('semanas' => 'Semanas', 'dias' => 'Dias');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'semanas', 'dias' => Grade::doMes($contexto, $nome),
            default => null,
        };
    }
}
