<?php

namespace Fx\Prog\Rel\Dre;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Relatório DRE por caixas e bancos (prog/rel/fin/grid.php:331, C029 198). Só leitura. As abas Por
 * conta (o demonstrativo do legado, outro.php) e Lançamentos dizem o que forma cada linha. O menu
 * ainda abre os Relatórios do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:59.
        return 198;
    }

    public function titulo(): string
    {
        return 'DRE';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array('contas' => 'Por conta', 'lancamentos' => 'Lançamentos');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'contas' => Lancamentos::porConta(),
            'lancamentos' => Lancamentos::umAUm(),
            default => null,
        };
    }
}
