<?php

namespace Fx\Prog\Cad\Unidades;

use Fx\Framework\Tela\Base;

/**
 * Unidades (D037). Aba de Configuração > Produtos (cad/produtosconfig); legado prog/cad/cad024.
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
        return 'Unidades';
    }

    public function exclui(): bool
    {
        return true;
    }
}
