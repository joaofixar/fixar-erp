<?php

namespace Fx\Prog\Cad\Feriadodatas;

use Fx\Framework\Tela\Base;

/** As datas de uma tabela de feriado: lista filha de cad/feriados. Exclui como o gExcluirLinha. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 84;
    }

    public function titulo(): string
    {
        return 'Data de feriado';
    }

    public function exclui(): bool
    {
        return true;
    }
}
