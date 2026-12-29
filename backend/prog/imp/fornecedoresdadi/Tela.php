<?php

namespace Fx\Prog\Imp\Fornecedoresdadi;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Cad\D024\Lista;
use Fx\Prog\Cad\D024\Papel;

/**
 * A lupa de fornecedor da D.I. e da PO (imp003/form.php:56): os fornecedores ativos, com a permissão da Importação (o cadastro pede
 * a dele). Não entra no menu.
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
        return array(49, 260, 261);
    }

    public function nome(): string
    {
        return 'Fornecedores';
    }

    public function titulo(): string
    {
        return 'Fornecedor';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Lista::definicao($contexto, Papel::fornecedor());
    }
}
