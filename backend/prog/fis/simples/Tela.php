<?php

namespace Fx\Prog\Fis\Simples;

use Fx\Framework\Tela\Base;

/**
 * Simples Nacional (T134). Gerada por ferramentas/tela a partir de prog/fis/fis010 (grid.php: fis010GridSimplesNacional; form.php: fis010FormCadastroSimplesNacional).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Simples Nacional [89].
        return 89;
    }

    public function titulo(): string
    {
        return 'Simples Nacional';
    }

    /** A grade do legado tem a coluna excluirLinha (prog/fis/fis010/grid.php:27). */
    public function exclui(): bool
    {
        return true;
    }
}
