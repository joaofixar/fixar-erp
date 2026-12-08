<?php

namespace Fx\Prog\Cad\Subgrupos;

use Fx\Framework\Tela\Base;

/**
 * Sub-Grupos (D002, conversão na D002A). Aba de Configuração > Produtos (cad/produtosconfig); legado prog/cad/cad028.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Produtos [63], a mesma do cad023 inteiro.
        return 63;
    }

    public function titulo(): string
    {
        return 'Sub-Grupos';
    }

    public function exclui(): bool
    {
        return true;
    }
}
