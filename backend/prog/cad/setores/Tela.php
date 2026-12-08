<?php

namespace Fx\Prog\Cad\Setores;

use Fx\Framework\Tela\Base;

/**
 * Setores (D060). Aba de Configuração > Produtos (cad/produtosconfig); legado prog/cad/cad027.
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
        return 'Setores';
    }

    public function exclui(): bool
    {
        return true;
    }
}
