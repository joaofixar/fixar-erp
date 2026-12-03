<?php

namespace Fx\Prog\Cad\Cad001;

use Fx\Framework\Tela\Base;

/**
 * Clientes e fornecedores (D024). Protótipo: grade principal e a aba cadastro.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Cliente/Fornecedor [1].
        return 1;
    }

    public function titulo(): string
    {
        return 'Clientes e Fornecedores';
    }

    public function tituloEditar(): string
    {
        return 'Editar Cliente/Fornecedor';
    }
}
