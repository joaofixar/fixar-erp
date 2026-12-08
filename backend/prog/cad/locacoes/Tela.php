<?php

namespace Fx\Prog\Cad\Locacoes;

use Fx\Framework\Tela\Base;

/**
 * Locações (D004), da empresa atual. Aba de Configuração > Produtos (cad/produtosconfig); legado
 * prog/cad/cad019 (cad019GridLocacao, cad019CadastroLocacoes). As etiquetas, desligadas no legado, não vieram.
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
        return 'Locações';
    }

    public function exclui(): bool
    {
        return true;
    }

    public function abasDaLista(): array
    {
        return array('armazens' => array('rotulo' => 'Armazéns', 'tela' => 'cad/armazens'));
    }
}
