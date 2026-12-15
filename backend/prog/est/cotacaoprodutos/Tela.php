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
    public const RECALCULAR = 'recalcularImpostos';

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

    /** A aba Agregados da edição do produto (tab.php:139). */
    public function filhas(): array
    {
        return array('agregados' => array('rotulo' => 'Agregados', 'tela' => 'est/cotacaoagregados', 'coluna' => 'T202_T219_Id', 'edicao' => 'aoLado'));
    }

    public function exclui(): bool
    {
        return true;
    }

    /** Nos itens marcados: o atualizarCFOP e o atualizarAliquota (form_func-ajax.php:366-520, 1232-1248) e o excluirItensMarcados (1219-1230). */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => self::RECALCULAR, 'rotulo' => 'Atualizar CFOP e alíquotas', 'onde' => 'selecao'),
            array('nome' => self::EXCLUIR, 'rotulo' => 'Excluir marcados', 'onde' => 'selecao', 'perigo' => true),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            self::EXCLUIR => Itens::excluir($contexto, $dados['chaves'] ?? array(), ($dados['confirmado'] ?? '') === 'S'),
            self::RECALCULAR => Itens::recalcular($contexto, $dados['chaves'] ?? array()),
            default => null,
        };
    }
}
