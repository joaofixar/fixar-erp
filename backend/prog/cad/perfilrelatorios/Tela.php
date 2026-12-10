<?php

namespace Fx\Prog\Cad\Perfilrelatorios;

use Fx\Framework\Tela\Base;

/**
 * Resumos/Relatórios, na ficha do perfil. No legado a aba está comentada
 * (prog/cad/cad032/tab.php:41), mas a lista e a gravação existem (gravarCampoResumoselatorios).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 84;
    }

    public function titulo(): string
    {
        return 'Resumos/Relatórios';
    }
}
