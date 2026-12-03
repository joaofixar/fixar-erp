<?php

namespace Fx\Prog\Cad\Cad015;

use Fx\Framework\Tela\Base;

/**
 * Centro de custos (D073).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Centro de Custos [9].
        return 9;
    }

    public function titulo(): string
    {
        return 'Cadastro de Centro de Custo';
    }

    public function tamanho(): array
    {
        return array(500, 320);
    }

    public function tituloEditar(): string
    {
        return 'Incluir Cadastro de Custos';
    }

    public function tamanhoEditar(): array
    {
        return array(400, 200);
    }
}
