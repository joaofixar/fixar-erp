<?php

namespace Fx\Prog\Cad\Despesascomex;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comex > Despesas (D191, cad017GridDespesas). Aba do cad/comexconfig.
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
        return 'Despesas';
    }

    public function titulo(): string
    {
        return 'Nova despesa';
    }

    public function tituloEditar(): string
    {
        return 'Despesa';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
