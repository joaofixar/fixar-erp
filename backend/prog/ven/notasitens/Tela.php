<?php

namespace Fx\Prog\Ven\Notasitens;

use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * Os produtos da nota (o ven003GridProdutos do Hardness, src/hardness3/prog/ven/ven003/grid.php:893).
 * Só existe como lista filha de ven/notas, com o formulário ao lado; na nota travada é consulta.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Notas::PERMISSAO;
    }

    public function titulo(): string
    {
        return 'Produto da nota';
    }

    public function nome(): string
    {
        return 'Produtos da nota';
    }

    public function travaCampos(): bool
    {
        return true;
    }

    public function exclui(): bool
    {
        return true;
    }
}
