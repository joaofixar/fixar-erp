<?php

namespace Fx\Prog\Cad\Certificadoprodutos;

use Fx\Framework\Tela\Base;

/**
 * Os produtos de um certificado (T303): a aba Produtos do cad007 (cad007ContentProdutos,
 * src/hardness3/prog/cad/cad007/content.php:66-84). Abre como lista filha da ficha do certificado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return null;
    }

    public function titulo(): string
    {
        return 'Produto do certificado';
    }

    public function nome(): string
    {
        return 'Produtos do certificado';
    }

    public function exclui(): bool
    {
        return true;
    }
}
