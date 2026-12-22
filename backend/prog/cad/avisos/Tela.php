<?php

namespace Fx\Prog\Cad\Avisos;

use Fx\Framework\Tela\Base;

/**
 * Os avisos da área de trabalho (C032), aba da tela de Empresas, legado cad031 (tab.php:20 e 90-100,
 * cad031GridAvisosIndex). A ficha leva o texto e a imagem de fundo; os perfis que veem o aviso (C036)
 * são a lista filha, que o shell filtra (publico/area.php). Exclui como o gExcluirLinha.
 */
class Tela extends Base
{
    public function permissao(): ?int
    {
        return 57;
    }

    public function titulo(): string
    {
        return 'Avisos';
    }

    public function tituloEditar(): string
    {
        return 'Aviso';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function filhas(): array
    {
        return array('perfis' => array('rotulo' => 'Perfis', 'tela' => 'cad/avisoperfis', 'coluna' => 'C036_C032_Id'));
    }
}
