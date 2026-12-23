<?php

namespace Fx\Prog\Crm\Itenspreco;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Os produtos da tabela de preço do cliente, abertos pelo clique na Tabela Preço
 * (grid.php:6938-6941). A permissão é a da aba (tab.php:120-122).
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
        return 'Preços do cliente';
    }

    public function titulo(): string
    {
        return 'Preço';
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
