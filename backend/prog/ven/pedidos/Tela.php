<?php

namespace Fx\Prog\Ven\Pedidos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Grade;
use Fx\Prog\Ven\Crm\Tela as Crm;

/**
 * Pedidos de venda (T005), opção própria no menu de Vendas (Jhon, 16/12). Era a aba Pedidos do C.R.M.
 * (ven/crm). A lista é a Grade::pedidos de lá, e a janela é a mesma do documento
 * (frontend/src/desktop/livres/ven/crm.tsx, aba "pedidos"): as consultas e os comandos vão ao C.R.M.,
 * com a mesma carteira do vendedor e as mesmas regras. O pedido nasce do orçamento (Gerar Pedido),
 * então a lista não tem Incluir.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 14;
    }

    public function nome(): string
    {
        return 'Pedidos';
    }

    public function titulo(): string
    {
        return 'Pedido';
    }

    public function desenho(): string
    {
        return 'react';
    }

    public function edicao(): string
    {
        return 'livre';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::pedidos($contexto);
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return (new Crm())->consulta($nome, $contexto, $dados);
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return (new Crm())->comando($nome, $contexto, $dados);
    }
}
