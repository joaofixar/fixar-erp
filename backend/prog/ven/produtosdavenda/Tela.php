<?php

namespace Fx\Prog\Ven\Produtosdavenda;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras as RegrasDaTela;
use Fx\Prog\Est\Produtosdacompra\Grade;
use Fx\Prog\Est\Produtosdacompra\Regras;
use Fx\Prog\Ven\Notas\Tela as Notas;

/**
 * A lupa de produto da nota: a mesma lista da compra, com a permissão das Notas Fiscais (a lupa da
 * compra pede a da cotação, que a faturista pode não ter). Não entra no menu.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Notas::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return (new Grade())->definicao($contexto);
    }

    public function regras(): RegrasDaTela
    {
        return new Regras();
    }
}
