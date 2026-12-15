<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Os produtos da cotação (est015GridProdutos e est015FormProdutos, src/hardness3/prog/est/est015).
 * Só existe como lista filha de est/cotacoes, com o formulário ao lado.
 */
final class Tela extends Base
{
    public const EXCLUIR = 'excluirMarcados';

    public function permissao(): ?int
    {
        return 170;
    }

    public function nome(): string
    {
        return 'Produtos';
    }

    public function titulo(): string
    {
        return 'Produto da cotação';
    }

    public function exclui(): bool
    {
        return true;
    }

    /** O excluirItensMarcados (form_func-ajax.php:1219-1230): os itens marcados, de uma vez. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(array('nome' => self::EXCLUIR, 'rotulo' => 'Excluir marcados', 'onde' => 'selecao', 'perigo' => true));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === self::EXCLUIR ? Itens::excluir($contexto, $dados['chaves'] ?? array(), ($dados['confirmado'] ?? '') === 'S') : null;
    }
}
