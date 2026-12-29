<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Framework\Tela\Base;

/**
 * Os itens da PO (imp005GridProduto e imp005FormProdutoIncluir, src/hardness3/prog/imp/imp005). Só existe como lista
 * filha de imp/po, com o formulário ao lado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 261;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto da PO';
    }

    public function exclui(): bool
    {
        return true;
    }
}
