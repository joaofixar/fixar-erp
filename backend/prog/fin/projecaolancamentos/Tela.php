<?php

namespace Fx\Prog\Fin\Projecaolancamentos;

use Fx\Framework\Tela\Base;
use Fx\Prog\Fin\Projecao\Projecao;

/** A aba Lançamentos da Projeção Orçamentária (fin009, C029 150), com a conta editável. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Projecao::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Lançamentos da Projeção';
    }

    public function titulo(): string
    {
        return 'Lançamentos';
    }

    public function tituloEditar(): string
    {
        return 'Lançamento';
    }

    public function inclui(): bool
    {
        return false;
    }
}
