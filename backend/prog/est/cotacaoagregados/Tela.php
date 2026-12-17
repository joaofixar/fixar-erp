<?php

namespace Fx\Prog\Est\Cotacaoagregados;

use Fx\Framework\Tela\Base;

/**
 * Os agregados do produto da cotação (est015ContentAgregados, src/hardness3/prog/est/est015/content.php:1120-1140):
 * lista filha do item (est/cotacaoprodutos), que já é filha da cotação.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Agregados';
    }

    public function titulo(): string
    {
        return 'Agregado do produto';
    }

    public function exclui(): bool
    {
        return true;
    }
}
