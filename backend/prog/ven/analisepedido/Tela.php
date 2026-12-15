<?php

namespace Fx\Prog\Ven\Analisepedido;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Analise;

/**
 * Análise de Pedido no desktop novo (o ven013 do Hardness, menu Vendas [99]): a fila dos pedidos
 * em Analise Com. (13), que o Liberar para Expedição mandou para a alçada. Aprovar e Negar ficam
 * nas linhas marcadas; o clique na linha abre o pedido na janela do C.R.M., só para leitura.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Analise::PERMISSAO[Analise::PEDIDO];
    }

    public function nome(): string
    {
        return 'Análise de Pedido';
    }

    public function titulo(): string
    {
        return 'Pedido';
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
        return Analise::comandosDaLista(Analise::PEDIDO);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Analise::executar(Analise::PEDIDO, $nome, $contexto, $dados);
    }
}
