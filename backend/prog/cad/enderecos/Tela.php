<?php

namespace Fx\Prog\Cad\Enderecos;

use Fx\Framework\Tela\Base;

/**
 * Os endereços de entrega, cobrança e redespacho de um cliente ou fornecedor (D148): a aba
 * Endereços da ficha do cad001 (cad001GridEnderecos, src/hardness3/prog/cad/cad001/tab.php:56).
 * Abre como lista filha da ficha (d024\TelaDoPapel::filhas); o registro abre em janela, como lá.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return null;
    }

    public function titulo(): string
    {
        return 'Endereço';
    }

    public function nome(): string
    {
        return 'Endereços';
    }

    public function exclui(): bool
    {
        return true;
    }
}
