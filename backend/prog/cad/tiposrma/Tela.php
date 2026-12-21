<?php

namespace Fx\Prog\Cad\Tiposrma;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial > Tipo RMA (D164; legado prog/cad/cad062). Aba do cad/comercialconfig.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // crm/crm001/tab.php:603.
        return 216;
    }

    public function titulo(): string
    {
        return 'Tipos RMA';
    }

    public function tituloEditar(): string
    {
        return 'Tipo RMA';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
