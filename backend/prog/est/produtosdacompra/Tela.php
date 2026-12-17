<?php

namespace Fx\Prog\Est\Produtosdacompra;

use Fx\Framework\Tela\Base;

/**
 * A lupa de produto da compra (EST015::pesquisaGridItemCotacao, src/hardness3/bibliotecas/classes/EST015.php:9593-9680):
 * o produto da empresa (D009), que é o que o item da cotação grava. Não entra no menu.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // Abre de dentro da cotação (Cotação Compra, C029 170).
        return 170;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto';
    }
}
