<?php

namespace Fx\Prog\Rel\Faturamento;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Relatório Faturamento (prog/rel/ven/grid.php:5, :197, :297, :408 e :512, C029 164), com uma aba
 * por dimensão. Só leitura. O menu ainda abre os Relatórios do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:41-46.
        return 164;
    }

    public function nome(): string
    {
        return 'Data';
    }

    public function titulo(): string
    {
        return 'Faturamento';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array('perfil' => 'Perfil', 'uf' => 'UF', 'vendedor' => 'Vendedor', 'departamento' => 'Departamento');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'perfil' => Grade::perfil($contexto),
            'uf' => Grade::uf($contexto),
            'vendedor' => Grade::vendedor($contexto),
            'departamento' => Grade::departamento($contexto),
            default => null,
        };
    }
}
