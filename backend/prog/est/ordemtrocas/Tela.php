<?php

namespace Fx\Prog\Est\Ordemtrocas;

use Fx\Framework\Tela\Base;

/**
 * As trocas da OC (est016formTrocas e est016gridTrocas, src/hardness3/prog/est/est016): lista filha
 * de est/ordens, com o formulário ao lado. Exclui como o gExcluirLinha. A mesma T222 da cotação,
 * aqui pela T222_T224_Id.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Trocas';
    }

    public function titulo(): string
    {
        return 'Troca da ordem de compra';
    }

    public function exclui(): bool
    {
        return true;
    }
}
