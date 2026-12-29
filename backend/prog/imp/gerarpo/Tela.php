<?php

namespace Fx\Prog\Imp\Gerarpo;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Gerar PO (imp004GridGerarPO, imp004/grid.php:1559-1730): os itens com saldo das Quotations, com a quantidade editável na
 * lista. Aba da imp/quotation. Diferença: gera com as linhas marcadas, não com tudo o que tem quantidade.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Compra::Quotation->permissao();
    }

    public function nome(): string
    {
        return 'Gerar PO';
    }

    public function titulo(): string
    {
        return 'Quantidade para a PO';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(array('nome' => 'gerar', 'rotulo' => 'Gerar PO', 'onde' => 'selecao'));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'gerar') {
            return null;
        }
        $itens = is_array($dados['chaves'] ?? null) ? array_values(array_unique(array_map('strval', $dados['chaves']))) : array();
        return Gerar::executar($contexto, $itens, ($dados['confirmado'] ?? '') === 'S');
    }
}
