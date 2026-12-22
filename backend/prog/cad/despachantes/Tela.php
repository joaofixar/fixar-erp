<?php

namespace Fx\Prog\Cad\Despachantes;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comex > Despachantes (D119, prog/cad/cad018). Aba do cad/comexconfig.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Comex [58].
        return 58;
    }

    public function nome(): string
    {
        return 'Despachantes';
    }

    public function titulo(): string
    {
        return 'Novo despachante';
    }

    public function tituloEditar(): string
    {
        return 'Despachante';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
