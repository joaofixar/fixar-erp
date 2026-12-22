<?php

namespace Fx\Prog\Est\Produtosdasnotasdofornecedor;

use Fx\Framework\Tela\Base;

/**
 * Os produtos das notas de um fornecedor (srm001GridNotasFiscaisRecebidasProdutosFornecedor,
 * srm001/grid.php:1549). Lista filha do est/srm. Não entra no menu nem na faixa.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 21;
    }

    public function nome(): string
    {
        return 'Produtos das notas';
    }

    public function titulo(): string
    {
        return 'Produto da nota recebida';
    }
}
