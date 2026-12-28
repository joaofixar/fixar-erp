<?php

namespace Fx\Prog\Crm\Clientes;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Cad\Clientes\Grade;
use Fx\Prog\Cad\D024\Lista;
use Fx\Prog\Cad\D024\Papel;

/**
 * A aba Clientes da bancada do C.R.M. (crm001, C029 121). Reusa a lista de cad/clientes;
 * o clique abre o painel, não a ficha. Ativos e inativos: tab.php:651-656.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 121;
    }

    public function tambemExige(): array
    {
        return array(104);
    }

    public function nome(): string
    {
        return 'Clientes';
    }

    public function titulo(): string
    {
        return 'Cliente';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return (new Grade())->definicao($contexto);
    }

    public function abasDaLista(): array
    {
        return array(Lista::INATIVOS => 'Inativos');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === Lista::INATIVOS ? Lista::daAba(Lista::INATIVOS, $contexto, Papel::cliente()) : null;
    }
}
