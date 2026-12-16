<?php

namespace Fx\Prog\Est\Ordemservicomateriais;

use Fx\Framework\Tela\Base;

/**
 * Os materiais do serviço da OC (est016grid04 e est016form04, src/hardness3/prog/est/est016):
 * lista filha de est/ordemservicos.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Materiais';
    }

    public function titulo(): string
    {
        return 'Material do serviço';
    }

    public function exclui(): bool
    {
        return true;
    }
}
