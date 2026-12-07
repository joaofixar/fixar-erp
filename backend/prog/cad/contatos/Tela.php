<?php

namespace Fx\Prog\Cad\Contatos;

use Fx\Framework\Tela\Base;

/**
 * Os contatos de um cliente ou fornecedor (D013): a aba Contatos da ficha do cad001
 * (cad001contentContatos, src/hardness3/prog/cad/cad001/content.php:148-181), com o formulário
 * em cima e a lista embaixo. Abre como lista filha da ficha (d024\TelaDoPapel::filhas).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return null;
    }

    public function titulo(): string
    {
        return 'Contato';
    }

    public function nome(): string
    {
        return 'Contatos';
    }

    public function exclui(): bool
    {
        return true;
    }
}
