<?php

namespace Fx\Prog\Est\Produtosdascotacoesdofornecedor;

use Fx\Framework\Tela\Base;

/** Lista filha do est/srm na visão do fornecedor (srm001GridProdutosCotacaoFornecedor). Não entra no menu nem na faixa. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // srm001TabPrincipalCliente mostra a Cotação Compra com a C029 170 (srm001/tab.php:95-97).
        return 170;
    }

    public function nome(): string
    {
        return 'Produtos das cotações';
    }

    public function titulo(): string
    {
        return 'Produto cotado';
    }
}
