<?php

namespace Fx\Prog\Est\Correios;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Postagem (est002GridPortalPostal, src/hardness3/prog/est/est002/grid.php:4419).
 * A permissão é a da expedição: a aba mora dentro dela.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 20;
    }

    public function nome(): string
    {
        return 'Correios';
    }

    public function titulo(): string
    {
        return 'Postagem';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function exclui(): bool
    {
        return true;
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }
}
