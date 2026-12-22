<?php

namespace Fx\Prog\Est\Movimentacao;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/** Movimentação (est003GridMovimentacao, src/hardness3/prog/est/est003/grid.php:1949). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 110;
    }

    public function nome(): string
    {
        return 'Movimentação';
    }

    public function titulo(): string
    {
        return 'Movimentação';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }
}
