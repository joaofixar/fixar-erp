<?php

namespace Fx\Prog\Cad\Aplicacoes;

use Fx\Framework\Tela\Base;

/**
 * Aplicações (D015). Aba de Configuração > Produtos (cad/produtosconfig); legado prog/cad/cad029.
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
        return 'Aplicações';
    }

    public function exclui(): bool
    {
        return true;
    }
}
