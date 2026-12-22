<?php

namespace Fx\Prog\Cad\Tipostransporte;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial > Tipos de Transporte (D036; legado prog/cad/cad047). Aba do cad/comercialconfig.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // crm/crm001/tab.php:585.
        return 92;
    }

    public function titulo(): string
    {
        return 'Tipos de Transporte';
    }

    public function tituloEditar(): string
    {
        return 'Tipo de Transporte';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha); o registro em uso é recusado (Servico\Exclusao).
        return true;
    }
}
