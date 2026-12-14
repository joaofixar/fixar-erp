<?php

namespace Fx\Prog\Est\Expedicaoitens;

use Fx\Framework\Tela\Base;

/**
 * Os itens do pedido na ficha da expedição (a est002GridProdutosPedido do Hardness,
 * src/hardness3/prog/est/est002/tab.php est002TabPedido). Só existe como lista filha de
 * est/expedicao, só para consulta.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 20;
    }

    public function titulo(): string
    {
        return 'Item do pedido';
    }

    public function nome(): string
    {
        return 'Itens do pedido';
    }
}
