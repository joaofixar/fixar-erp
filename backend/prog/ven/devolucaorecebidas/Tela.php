<?php

namespace Fx\Prog\Ven\Devolucaorecebidas;

use Fx\Prog\Est\Rmadevolucaorecebidas\Tela as DoRma;

/** Nota de Devolução de Vendas (DEV), origem recebidas: a aba do RMA com a permissão da entrada do menu. */
final class Tela extends DoRma
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Vendas > Nota de Devolução [179].
        return 179;
    }
}
