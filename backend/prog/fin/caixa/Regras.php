<?php

namespace Fx\Prog\Fin\Caixa;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A conta se cadastra em Cadastros > Bancos (cad/bancos); aqui só se lança nela. */
final class Regras extends Base
{
    public const SO_CONSULTA = 'A conta se cadastra em Bancos; aqui se lança, transfere e confere o extrato.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::SO_CONSULTA;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Contas::conta($contexto, $id) !== null;
    }
}
