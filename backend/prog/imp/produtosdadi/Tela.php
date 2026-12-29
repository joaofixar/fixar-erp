<?php

namespace Fx\Prog\Imp\Produtosdadi;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Framework\Tela\Regras as RegrasDaTela;
use Fx\Prog\Est\Produtosdacompra\Grade;
use Fx\Prog\Est\Produtosdacompra\Regras;

/**
 * A lupa de produto da D.I. e da PO (imp003/form.php:874-899): a mesma lista da compra, sem os pré-cadastros e com a permissão da
 * Importação (a lupa da compra pede a da cotação, que quem importa pode não ter). Não entra no menu.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return null;
    }

    /** A Importação ou a Purchase Order: quem compra lá fora pode não ter a D.I. */
    public function ouExige(): array
    {
        return array(49, 261);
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
        return (new Grade("IFNULL(D001_Flag_Pre_Cadastro, '') != 'S'"))->definicao($contexto);
    }

    public function regras(): RegrasDaTela
    {
        return new Regras();
    }
}
