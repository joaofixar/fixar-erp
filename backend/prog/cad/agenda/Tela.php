<?php

namespace Fx\Prog\Cad\Agenda;

use Fx\Framework\Tela\Base;

/**
 * Agenda de Contatos (D117). Gerada por ferramentas/tela a partir de prog/cad/cad013 (grid.php: cad013GridAgendaContatos; form.php: cad013FormEditarContatos).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Agenda de Contatos [4].
        return 4;
    }

    public function titulo(): string
    {
        return 'Agenda de Contatos';
    }

    public function desenho(): string
    {
        return 'react';
    }
}
