<?php

namespace Fx\Prog\Fis\Ncmgrupo;

use Fx\Framework\Tela\Base;

/**
 * NCM por Grupo (T025). De prog/fis/fis004: a grade fis004GridGrupo e a ficha fis004FormGrupo.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: NCM por Grupo [44].
        return 44;
    }

    public function titulo(): string
    {
        return 'NCM por Grupo';
    }

    /** O legado apaga pela grade (excluirLinha). */
    public function exclui(): bool
    {
        return true;
    }
}
