<?php

namespace Fx\Prog\Cad\Portadorespagar;

use Fx\Framework\Tela\Base;

/**
 * Portadores a Pagar (D031). Aba de Configuração > Financeiro (cad/financeiroconfig); legado
 * prog/cad/cad021 (cad021GridPortadoresPagar, cad021FormCadastroPortador).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // fin/fin001/tab.php:520: a aba Portadores a Pagar pede a C029 60.
        return 60;
    }

    public function titulo(): string
    {
        return 'Portadores a Pagar';
    }

    public function tituloEditar(): string
    {
        return 'Portador a Pagar';
    }

    public function exclui(): bool
    {
        return true;
    }
}
