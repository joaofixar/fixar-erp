<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Produtos (D001). Gerada por ferramentas/tela a partir de prog/cad/cad002 (grid.php: lista; form.php: form2Comum).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Produtos [5].
        return 5;
    }

    public function titulo(): string
    {
        return 'Produtos';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    /** O produto no inspetor da bancada: PRODUTO, PREÇO E CUSTO, ESTOQUE e as últimas vendas. */
    public function inspetor(Contexto $contexto, string $chave, string $aba): ?array
    {
        return Inspecao::doProduto($contexto, $chave);
    }
}
