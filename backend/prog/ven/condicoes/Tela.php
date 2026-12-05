<?php

namespace Fx\Prog\Ven\Condicoes;

use Fx\Framework\Tela\Base;

/**
 * Faixas de condição de pagamento (docs/adr/0021). Lista padrão, no desktop novo.
 * A permissão é a de Orçamentos (menu.php, C029 14): quem vende mantém a faixa.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 14;
    }

    public function nome(): string
    {
        return 'Condições de pagamento';
    }

    public function titulo(): string
    {
        return 'Condição de pagamento';
    }

    public function tituloEditar(): string
    {
        return 'Condição de pagamento';
    }

    public function desenho(): string
    {
        return 'react';
    }

    public function tamanho(): array
    {
        return array(640, 420);
    }

    public function tamanhoEditar(): array
    {
        return array(520, 320);
    }
}
