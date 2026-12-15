<?php

namespace Fx\Prog\Est\Cotacaotrocas;

use Fx\Framework\Tela\Base;

/**
 * As trocas da cotação (est015FormTrocas e est015GridTrocas, src/hardness3/prog/est/est015): lista
 * filha de est/cotacoes, com o formulário ao lado. Exclui como o gExcluirLinha.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Trocas';
    }

    public function titulo(): string
    {
        return 'Troca da cotação';
    }

    public function exclui(): bool
    {
        return true;
    }
}
