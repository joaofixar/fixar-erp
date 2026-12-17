<?php

namespace Fx\Prog\Est\Rmadocumentos;

use Fx\Framework\Tela\Base;

/**
 * Documentos do chamado de RMA (est011ContentDocumentos, src/hardness3/prog/est/est011/content.php).
 * A lista é da ficha do chamado (est/rma, Tela::filhas). A permissão é a do RMA.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 98;
    }

    public function nome(): string
    {
        return 'Documentos';
    }

    public function titulo(): string
    {
        return 'Documento';
    }

    public function exclui(): bool
    {
        // A coluna de exclusão da lista (est011/grid.php:411).
        return true;
    }
}
