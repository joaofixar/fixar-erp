<?php

namespace Fx\Prog\Cad\Armazens;

use Fx\Framework\Tela\Base;

/**
 * Armazéns (D146), de todas as empresas. Aba de Locações (cad/locacoes); legado prog/cad/cad019
 * (cad019GridArmazem, cad019CadastroArmazem).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Produtos [63], a aba que abre o cad019.
        return 63;
    }

    public function titulo(): string
    {
        return 'Armazéns';
    }

    public function exclui(): bool
    {
        return true;
    }
}
