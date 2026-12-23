<?php

namespace Fx\Prog\Est\Rmadevolucaoemitidas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Rma\Devolucao;

/**
 * Itens das notas emitidas para devolver (ven003GridDevolucao, src/hardness3/prog/ven/ven003/grid.php:2028).
 * Aba do RMA, com a permissão dele; a Nota de Devolução de Vendas herda (ven/devolucaoemitidas).
 */
class Tela extends Base
{
    public function permissao(): ?int
    {
        return 98;
    }

    public function nome(): string
    {
        return 'Gerar nota devolução (Origem emitidas)';
    }

    public function titulo(): string
    {
        return 'Item da nota';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(Devolucao::comando($contexto, false));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'gerar' ? Devolucao::gerar($contexto, $dados, false) : null;
    }
}
