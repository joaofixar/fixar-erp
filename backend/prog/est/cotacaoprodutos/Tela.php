<?php

namespace Fx\Prog\Est\Cotacaoprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Cotacoes\Empresas;

/**
 * Os produtos da cotação (est015GridProdutos e est015FormProdutos, src/hardness3/prog/est/est015).
 * Só existe como lista filha de est/cotacoes, com o formulário ao lado.
 */
final class Tela extends Base
{
    public const EXCLUIR = 'excluirMarcados';
    public const RECALCULAR = 'recalcularImpostos';
    public const DIVIDIR = 'dividir';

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
            // Dividir Orçamento (est015/outro.php:395): os marcados vão para uma cotação nova.
            array('nome' => self::DIVIDIR, 'rotulo' => 'Dividir', 'onde' => 'selecao', 'campos' => array(
                array('id' => 'empresa', 'rotulo' => 'Empresa', 'tipo' => 'escolha', 'opcoes' => Empresas::opcoes($contexto), 'valor' => (string) $contexto->empresa, 'obrigatorio' => true),
            )),
            array('nome' => self::EXCLUIR, 'rotulo' => 'Excluir marcados', 'onde' => 'selecao', 'perigo' => true),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            self::EXCLUIR => Itens::excluir($contexto, $dados['chaves'] ?? array(), ($dados['confirmado'] ?? '') === 'S'),
            self::RECALCULAR => Itens::recalcular($contexto, $dados['chaves'] ?? array()),
            self::DIVIDIR => Empresas::dividir($contexto, (string) ($dados['pai'] ?? ''), $dados['chaves'] ?? array(), (string) ($dados['empresa'] ?? '')),
            default => null,
        };
    }
}
