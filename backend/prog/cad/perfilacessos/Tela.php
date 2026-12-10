<?php

namespace Fx\Prog\Cad\Perfilacessos;

use Fx\Framework\Tela\Base;

/**
 * Acessos: Menu, na ficha do perfil (cad032TabCadastroPerfil, tab.php:37): marcar a caixa libera a
 * opção para o perfil (POST marcar/, Servico\Marcacao). O botão Incluir do legado
 * (cad032FormIncluirAcesso) não vem.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 84;
    }

    public function titulo(): string
    {
        return 'Acessos: Menu';
    }
}
