<?php

namespace Fx\Prog\Est\Ordemprodutos;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Est\Ordens\Status;

/**
 * Os produtos da OC (est016grid02 e est016form02/est016FormProdutosEditar, src/hardness3/prog/est/est016).
 * Só existe como lista filha de est/ordens, com o formulário ao lado (est016content04, content.php:865-884).
 */
final class Tela extends Base
{
    public const RECALCULAR = 'recalcularImpostos';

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

    /** cancelarProduto (EST016.php:6424). A observação entra no histórico, como o ticket pede. */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        if ($acaoId === null || !$this->regras()->pertence($contexto, $acaoId)) {
            return array();
        }
        return array(array(
            'nome' => 'cancelarItem',
            'rotulo' => 'Cancelar item',
            'campos' => array(array('id' => 'observacao', 'rotulo' => 'Observação', 'tipo' => 'texto', 'obrigatorio' => true)),
        ));
    }

    /** Nos itens marcados: Atualizar Aliquotas e Atualizar CFOP (content.php:631-644), num comando só, como na cotação. */
    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(array('nome' => self::RECALCULAR, 'rotulo' => 'Atualizar CFOP e alíquotas', 'onde' => 'selecao'));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === self::RECALCULAR) {
            return Itens::recalcular($contexto, $dados['chaves'] ?? array());
        }
        if ($nome !== 'cancelarItem') {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        if (!$this->regras()->pertence($contexto, $id)) {
            return array('ok' => false, 'geral' => 'Item não encontrado.');
        }
        return Status::cancelarItem($contexto, $id, (string) ($dados['observacao'] ?? ''));
    }
}
