<?php

namespace Fx\Prog\Cad\Checklistprocessos;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comex > Checklist de processos (D122, prog/cad/cad038). Aba do cad/comexconfig.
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
        return 'Checklist de processos';
    }

    public function titulo(): string
    {
        return 'Novo item do checklist';
    }

    public function tituloEditar(): string
    {
        return 'Item do checklist';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
