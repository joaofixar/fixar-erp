<?php

namespace Fx\Prog\Est\Montagens;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/** Montagens (est007GridMontagens, src/hardness3/prog/est/est007/grid.php:12). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // est003/tab.php:81, a C029 24.
        return 24;
    }

    public function nome(): string
    {
        return 'Montagens/Desmontagens';
    }

    public function titulo(): string
    {
        return 'Montagem';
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
