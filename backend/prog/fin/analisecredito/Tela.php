<?php

namespace Fx\Prog\Fin\Analisecredito;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Analise;

/**
 * Análise de Crédito no desktop novo (o fin007 do Hardness, menu Financeiro [39]): a fila dos
 * pedidos em Financeiro (6). Liberar, Não liberar, Devolver ao vendedor e Aguardar ficam nas
 * linhas marcadas (Credito); o clique na linha abre o pedido na janela do C.R.M., só para leitura.
 * A aba Notas (Notas) é a Análise de Crédito (Nota) do legado; o clique nela abre o cliente na
 * janela do limite (fin/limites), que responde pela consulta e pelo comando dela.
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

    public function abasDaLista(): array
    {
        return array(Notas::ABA => 'Notas');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === Notas::ABA ? Notas::grade($contexto) : null;
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === 'cliente') {
            return (new \Fx\Prog\Fin\Limites\Tela())->consulta($nome, $contexto, $dados);
        }
        return Analise::consulta($nome, $contexto, $dados);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return $aba === Notas::ABA ? Notas::comandos() : Credito::comandosDaLista();
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        // O Alterar limite da janela do cliente: a mesma C029 39, conferida no Limites.
        if ($nome === 'alterarLimite') {
            return (new \Fx\Prog\Fin\Limites\Tela())->comando($nome, $contexto, $dados);
        }
        return Notas::executar($nome, $contexto, $dados) ?? Credito::executar($nome, $contexto, $dados);
    }
}
