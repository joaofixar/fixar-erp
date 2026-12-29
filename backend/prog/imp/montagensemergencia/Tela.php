<?php

namespace Fx\Prog\Imp\Montagensemergencia;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Montagensemergencia\Tela as Nacional;
use Fx\Prog\Imp\Compras\Gerar;

/** A mesma lista da compra nacional, sem recorte de importado (est019/grid.php:2650-2680), com a permissão da internacional. */
final class Tela extends Nacional
{
    public function permissao(): ?int
    {
        return 259;
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(Gerar::ATUALIZAR);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'calcular' ? Gerar::calcular($contexto, 'T006', Gerar::chaves($dados)) : null;
    }
}
