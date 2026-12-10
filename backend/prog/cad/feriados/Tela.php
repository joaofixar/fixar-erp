<?php

namespace Fx\Prog\Cad\Feriados;

use Fx\Framework\Tela\Base;

/**
 * Feriados (D206), a aba da janela Usuários/Perfis (tab.php:28). A ficha leva a aba Datas
 * (cad030FeriadosTabEdicao, tab.php:160-176). O legado não exclui a tabela de feriado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Usuários/Perfis [84].
        return 84;
    }

    public function titulo(): string
    {
        return 'Feriados';
    }

    public function tituloEditar(): string
    {
        return 'Feriado';
    }

    public function filhas(): array
    {
        return array('datas' => array('rotulo' => 'Datas', 'tela' => 'cad/feriadodatas', 'coluna' => 'D207_D206_Id'));
    }
}
