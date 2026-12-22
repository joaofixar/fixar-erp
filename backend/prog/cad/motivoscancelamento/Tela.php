<?php

namespace Fx\Prog\Cad\Motivoscancelamento;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial > Motivos Cancelamento (D047; legado prog/cad/cad046, cad046GridMotivosCancelamento e
 * cad046FormCadastroMotivosCancelamento). Aba do cad/comercialconfig.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // crm/crm001/tab.php:582.
        return 71;
    }

    public function titulo(): string
    {
        return 'Motivos de Cancelamento';
    }

    public function tituloEditar(): string
    {
        return 'Motivo de Cancelamento';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
