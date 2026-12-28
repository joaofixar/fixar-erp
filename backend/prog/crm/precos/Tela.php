<?php

namespace Fx\Prog\Crm\Precos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * A aba Tabela Preço da bancada (crm001, tab.php:120-122): orçamentos, pedidos ou a 200.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 104;
    }

    public function ouExige(): array
    {
        return array(130, 131, 200);
    }

    public function nome(): string
    {
        return 'Tabela Preço';
    }

    public function titulo(): string
    {
        return 'Tabela de preços';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }
}
