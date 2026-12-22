<?php

namespace Fx\Prog\Rel\Analiticocompras;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Rel\Analitico;

/**
 * Relatório Analítico de compras (prog/rel/ven/grid.php:1202, :1541, :1874 e :2198, C029 226). Só
 * leitura. O menu ainda abre os Relatórios do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:53-56.
        return 226;
    }

    public function nome(): string
    {
        return 'Fornecedor R$';
    }

    public function titulo(): string
    {
        return 'Analítico de compras';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array('fornecedorqtde' => 'Fornecedor Qtde', 'produto' => 'Produto R$', 'produtoqtde' => 'Produto Qtde');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'fornecedorqtde' => Grade::fornecedor($contexto, true),
            'produto' => Analitico::produto($contexto, Analitico::COMPRAS, false),
            'produtoqtde' => Analitico::produto($contexto, Analitico::COMPRAS, true),
            default => null,
        };
    }
}
