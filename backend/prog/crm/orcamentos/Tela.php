<?php

namespace Fx\Prog\Crm\Orcamentos;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Ven\Crm\Grade;
use Fx\Prog\Ven\Crm\Tela as Crm;

/**
 * A aba Orçamentos da bancada do C.R.M. (crm001, C029 130). Reusa a lista e o documento
 * de ven/crm; a permissão da aba é a do Hardness (tab.php:52-54), não a 14 do menu Orçamentos.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 130;
    }

    public function tambemExige(): array
    {
        // A aba só existe dentro da janela do C.R.M. [104] (crm001/tab.php:52-54).
        return array(104);
    }

    public function nome(): string
    {
        return 'Orçamentos';
    }

    public function titulo(): string
    {
        return 'Orçamento';
    }

    public function desenho(): string
    {
        return 'react';
    }

    public function edicao(): string
    {
        return 'livre';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return (new Grade())->definicao($contexto);
    }

    // O número do pedido na lista de orçamentos (abreAba), como em ven/crm.
    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'pedidos' ? Grade::pedidos($contexto) : null;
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
