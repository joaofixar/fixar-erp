<?php

namespace Fx\Prog\Fin\Analisecredito;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Analise;

/**
 * Análise de Crédito no desktop novo (o fin007 do Hardness, menu Financeiro [39]): a fila dos
 * pedidos em Financeiro (6). Liberar, Não liberar, Devolver ao vendedor e Aguardar ficam nas
 * linhas marcadas (Credito); o clique na linha abre o pedido na janela do C.R.M., só para leitura.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return Credito::PERMISSAO;
    }

    public function nome(): string
    {
        return 'Análise de Crédito';
    }

    public function titulo(): string
    {
        return 'Pedido';
    }

    /** É uma fila: o pedido chega pelo Liberar para Expedição. */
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
        return Credito::comandosDaLista();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return Credito::executar($nome, $contexto, $dados);
    }
}
