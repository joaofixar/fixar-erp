<?php

namespace Fx\Prog\Fis\Paises;

use Fx\Framework\Tela\Base;

/**
 * Países (D030). Gerada por ferramentas/tela a partir de prog/fis/fis009 (grid.php: fis009GridPaises; form.php: fis009FormCadastroPais).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Países [85].
        return 85;
    }

    public function titulo(): string
    {
        return 'Países';
    }

    /** A grade do legado tem a coluna excluirLinha (prog/fis/fis009/grid.php). */
    public function exclui(): bool
    {
        return true;
    }
}
