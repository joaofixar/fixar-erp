<?php

namespace Fx\Prog\Cad\Participantes;

use Fx\Framework\Tela\Base;

/**
 * Nota Fiscal (C043). Gerada por ferramentas/tela a partir de prog/cad/cad068 (grid.php: cad068GridParticipanteXML; form.php: cad068FormIncluirParticipante).
 * Os participantes autorizados a baixar o XML da nota, por empresa.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Nota Fiscal [266].
        return 266;
    }

    public function titulo(): string
    {
        return 'Nota Fiscal';
    }

    /** A grade do legado tem a coluna excluirLinha (prog/cad/cad068/grid.php:15). */
    public function exclui(): bool
    {
        return true;
    }
}
