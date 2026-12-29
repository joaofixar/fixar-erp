<?php

namespace Fx\Prog\Imp\Quotationoc;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Trazer itens das ordens de compra abertas do fornecedor da Quotation (imp004GridImportarItensOC, imp004/grid.php:1368-1442):
 * filha de imp/quotation. Diferença: traz as linhas marcadas, e não tudo o que alguém deixou com quantidade.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Compra::Quotation->permissao();
    }

    public function nome(): string
    {
        return 'Itens da OC';
    }

    public function titulo(): string
    {
        return 'Quantidade para a Quotation';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(array('nome' => 'trazer', 'rotulo' => 'Trazer para a Quotation', 'onde' => 'selecao'));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return $nome === 'trazer' ? Trazer::executar($contexto, (string) ($dados['pai'] ?? ''), $dados['chaves'] ?? array()) : null;
    }
}
