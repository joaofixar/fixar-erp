<?php

namespace Fx\Prog\Imp\Quotationgrupo;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Tela\Base;

/**
 * A comparação das Quotations do grupo (imp004GridCotacoesGrupo, imp004/grid.php:1736-1805): filha de imp/quotation.
 * Diferença: o Hardness só lista os documentos; aqui vêm os itens, o mesmo produto em linhas vizinhas, como na cotação
 * nacional (est/cotacaogrupo).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Compra::Quotation->permissao();
    }

    public function nome(): string
    {
        return 'Comparar grupo';
    }

    public function titulo(): string
    {
        return 'Item do grupo';
    }

    public function inclui(): bool
    {
        return false;
    }
}
