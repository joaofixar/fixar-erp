<?php

namespace Fx\Prog\Cad\Moedas;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial > Moedas (D044; legado prog/cad/cad059). Aba do cad/comercialconfig.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // crm/crm001/tab.php:588.
        return 194;
    }

    public function titulo(): string
    {
        return 'Moedas';
    }

    public function tituloEditar(): string
    {
        return 'Moeda';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
