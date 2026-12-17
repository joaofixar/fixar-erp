<?php

namespace Fx\Prog\Est\Retornados;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Item que voltou da separação (est002GridPedidosRetornados, src/hardness3/prog/est/est002/grid.php:2968).
 * Encerrar a linha apaga o T238, como o excluirLinha da aba antiga. A permissão é a da expedição.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 20;
    }

    public function nome(): string
    {
        return 'Pedidos retornados';
    }

    public function titulo(): string
    {
        return 'Item retornado';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function exclui(): bool
    {
        return true;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }
}
