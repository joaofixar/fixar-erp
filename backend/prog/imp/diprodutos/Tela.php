<?php

namespace Fx\Prog\Imp\Diprodutos;

use Fx\Framework\Tela\Base;

/**
 * Os itens da D.I. (imp003GridProduto e imp003FormProdutoIncluir, src/hardness3/prog/imp/imp003). Só existe como
 * lista filha de imp/di, com o formulário ao lado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto da D.I.';
    }

    public function exclui(): bool
    {
        return true;
    }
}
