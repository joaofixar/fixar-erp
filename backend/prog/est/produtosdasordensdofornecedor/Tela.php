<?php

namespace Fx\Prog\Est\Produtosdasordensdofornecedor;

use Fx\Framework\Tela\Base;

/** Lista filha do est/srm na visão do fornecedor (srm001GridProdutosOrdensComprasFornecedor). Não entra no menu nem na faixa. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001TabPrincipalCliente mostra a Ordem Compra com a C029 171 (srm001/tab.php:98-100).
        return 171;
    }

    public function nome(): string
    {
        return 'Produtos das ordens';
    }

    public function titulo(): string
    {
        return 'Produto da ordem de compra';
    }
}
