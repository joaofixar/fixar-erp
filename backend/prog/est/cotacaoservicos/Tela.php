<?php

namespace Fx\Prog\Est\Cotacaoservicos;

use Fx\Framework\Tela\Base;

/**
 * Os serviços da cotação (est015FormServicos e est015GridServicos, src/hardness3/prog/est/est015):
 * lista filha de est/cotacoes, com o formulário ao lado. Exclui como o gExcluirLinha.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Serviços';
    }

    public function titulo(): string
    {
        return 'Serviço da cotação';
    }

    public function exclui(): bool
    {
        return true;
    }
}
