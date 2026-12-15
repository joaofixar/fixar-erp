<?php

namespace Fx\Prog\Est\Cotacaogrupo;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Os itens das cotações do grupo, para comparar e marcar o que comprar: o "Produtos X Fornecedor" do
 * legado (est015GridPrincipalComparar, est015/grid.php:2833-3470, aberto pela ficha em content.php:159)
 * numa linha por item, em vez de um bloco de colunas por fornecedor (decisão do ticket 19).
 * Filha de est/cotacoes pelo grupo da cotação.
 */
final class Tela extends Base
{
    public const PRECO = 'melhorPreco';
    public const PRAZO = 'melhorPrazo';

    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Grupo';
    }

    public function titulo(): string
    {
        return 'Item do grupo';
    }

    /** Os botões do comparativo com grupo (grid.php:3269-3270). */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => self::PRECO, 'rotulo' => 'Marcar melhor preço', 'onde' => 'lista'),
            array('nome' => self::PRAZO, 'rotulo' => 'Marcar melhor prazo', 'onde' => 'lista'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return in_array($nome, array(self::PRECO, self::PRAZO), true)
            ? Melhores::marcar($contexto, (string) ($dados['pai'] ?? ''), $nome === self::PRECO)
            : null;
    }
}
