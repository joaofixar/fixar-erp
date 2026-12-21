<?php

namespace Fx\Prog\Cad\Tiposagenda;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Comercial > Tipo agenda (D155; legado prog/cad/cad060, cad060GridTipoAgenda e
 * cad060FormIncluirTipoAgenda). Não exclui, como o legado: desativa pelo Ativo.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // crm/crm001/tab.php:594.
        return 204;
    }

    public function titulo(): string
    {
        return 'Tipos de Agenda';
    }

    public function tituloEditar(): string
    {
        return 'Tipo de Agenda';
    }
}
