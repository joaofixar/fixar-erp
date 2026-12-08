<?php

namespace Fx\Prog\Cad\Gruposproduto;

use Fx\Framework\Tela\Base;

/**
 * Grupos de produto (D003), a "Linha" do legado. Aba de Configuração > Produtos (cad/produtosconfig); legado prog/cad/cad026.
 * O upload da imagem (cad026FormCadastroImagem) ficou fora do lote 3. cad/grupos é o grupo de clientes.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Configuração > Produtos [63], a mesma do cad023 inteiro.
        return 63;
    }

    public function titulo(): string
    {
        return 'Grupos';
    }

    public function exclui(): bool
    {
        return true;
    }
}
