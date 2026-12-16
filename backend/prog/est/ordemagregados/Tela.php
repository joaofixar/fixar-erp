<?php

namespace Fx\Prog\Est\Ordemagregados;

use Fx\Framework\Tela\Base;

/**
 * Os agregados do item da OC (est016ContentAgregados, src/hardness3/prog/est/est016/content.php:1337-1352):
 * lista filha do item (est/ordemprodutos), que já é filha da ordem.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Agregados';
    }

    public function titulo(): string
    {
        return 'Agregado do item';
    }

    public function exclui(): bool
    {
        return true;
    }
}
