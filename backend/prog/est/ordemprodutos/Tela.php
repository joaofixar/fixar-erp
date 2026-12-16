<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Tela\Base;

/**
 * Os produtos da OC (est016grid02 e est016form02/est016FormProdutosEditar, src/hardness3/prog/est/est016).
 * Só existe como lista filha de est/ordens, com o formulário ao lado (est016content04, content.php:865-884).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 171;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto da ordem de compra';
    }

    /** A aba Agregados da edição do produto (tab.php:124, est016ContentAgregados). */
    public function filhas(): array
    {
        return array('agregados' => array('rotulo' => 'Agregados', 'tela' => 'est/ordemagregados', 'coluna' => 'T204_T225_Id', 'edicao' => 'aoLado'));
    }

    /** O gExcluirLinha da grade, com a trava da T225 (Regras::recusaExcluir). */
    public function exclui(): bool
    {
        return true;
    }
}
