<?php

namespace Fx\Prog\Rel\Resumovendedor;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Relatório Resumo do vendedor (prog/rel/ven/grid.php:2370, C029 177). Só leitura. O menu ainda abre
 * os Relatórios do Hardness.
 */
final class Tela extends Base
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
