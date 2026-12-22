<?php

namespace Fx\Prog\Rel\Analiticovendas;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Rel\Analitico;

/**
 * Relatório Analítico de vendas (prog/rel/ven/grid.php:1034, :1379, :1710 e :2036, C029 195). Só
 * leitura. O menu ainda abre os Relatórios do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:49-52.
        return 195;
    }

    public function nome(): string
    {
        return 'Cliente R$';
    }

    public function titulo(): string
    {
        return 'Analítico de vendas';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array('clienteqtde' => 'Cliente Qtde', 'produto' => 'Produto R$', 'produtoqtde' => 'Produto Qtde');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'clienteqtde' => Grade::cliente($contexto, true),
            'produto' => Analitico::produto($contexto, Analitico::VENDAS, false),
            'produtoqtde' => Analitico::produto($contexto, Analitico::VENDAS, true),
            default => null,
        };
    }
}
