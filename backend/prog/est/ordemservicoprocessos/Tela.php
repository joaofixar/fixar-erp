<?php

namespace Fx\Prog\Est\Ordemservicoprocessos;

use Fx\Framework\Tela\Base;

/**
 * Os processos do serviço da OC (est016grid05 e est016form05, src/hardness3/prog/est/est016):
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
        return 'Processos';
    }

    public function titulo(): string
    {
        return 'Processo do serviço';
    }

    public function exclui(): bool
    {
        return true;
    }
}
