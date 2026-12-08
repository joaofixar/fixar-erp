<?php

namespace Fx\Prog\Cad\Perifericos;

use Fx\Framework\Tela\Base;

/**
 * Periféricos (D175). Gerada por ferramentas/tela a partir de prog/cad/cad067 (grid.php: cad067GridImpressora; form.php: cad067FormCadastroImpressora).
 * Fica de fora o botão Download SMT Print (grid.php:43): o instalador não está no repositório.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Periféricos [246].
        return 246;
    }

    public function titulo(): string
    {
        return 'Periféricos';
    }

    /** A grade do legado tem a coluna excluirLinha (prog/cad/cad067/grid.php:21). */
    public function exclui(): bool
    {
        return true;
    }
}
