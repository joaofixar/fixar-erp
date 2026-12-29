<?php

namespace Fx\Prog\Imp\Poprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Tela\Base;

/**
 * Os itens da PO (imp005GridProduto e imp005FormProdutoIncluir, src/hardness3/prog/imp/imp005). Só existe como lista
 * filha de imp/po, com o formulário ao lado.
 */
class Tela extends Base
{
    protected const COMPRA = Compra::Po;

    public function permissao(): ?int
    {
        return static::COMPRA->permissao();
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto da ' . static::COMPRA->nome();
    }

    public function exclui(): bool
    {
        return true;
    }
}
