<?php

namespace Fx\Prog\Cad\Statusrma;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial > Status RMA (D162; legado prog/cad/cad062). Aba do cad/comercialconfig.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // crm/crm001/tab.php:600.
        return 216;
    }

    public function titulo(): string
    {
        return 'Status RMA';
    }

    public function tituloEditar(): string
    {
        return 'Status RMA';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
