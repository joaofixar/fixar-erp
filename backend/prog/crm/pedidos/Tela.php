<?php

namespace Fx\Prog\Crm\Pedidos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Grade;
use Fx\Prog\Ven\Crm\Tela as Crm;

/**
 * A aba Pedidos da bancada do C.R.M. (crm001, C029 131). Reusa a lista e o documento
 * de ven/pedidos; a permissão da aba é a do Hardness (tab.php:56-58), não a 14 do menu Pedidos.
 * O pedido nasce do orçamento, então a lista não tem Incluir.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 131;
    }

    public function tambemExige(): array
    {
        // A aba só existe dentro da janela do C.R.M. [104] (crm001/tab.php:56-58).
        return array(104);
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
