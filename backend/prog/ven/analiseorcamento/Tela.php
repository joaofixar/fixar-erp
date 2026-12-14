<?php

namespace Fx\Prog\Ven\Analiseorcamento;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Analise;

/**
 * Análise de Orçamento no desktop novo (o ven005 do Hardness, menu Vendas [18]): a fila dos
 * orçamentos que pediram aprovação da alçada. Aprovar e Negar ficam nas linhas marcadas; o
 * clique na linha abre o orçamento na janela do C.R.M., só para leitura (Crm\Analise).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Analise::PERMISSAO[Analise::ORCAMENTO];
    }

    public function nome(): string
    {
        return 'Análise de Orçamento';
    }

    public function titulo(): string
    {
        return 'Orçamento';
    }

    /** É uma fila: o documento nasce em Orçamentos e pedidos. */
    public function inclui(): bool
    {
        return false;
    }

    public function edicao(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Analise::consulta($nome, $contexto, $dados);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return Analise::comandosDaLista(Analise::ORCAMENTO);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Analise::executar(Analise::ORCAMENTO, $nome, $contexto, $dados);
    }
}
