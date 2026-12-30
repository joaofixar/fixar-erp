<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** Não há formulário: escrever (Escrita), marcar e excluir (Marcacao) são comandos. */
final class Regras extends Base
{
    public const RECUSA = 'E-mail não se altera por formulário. Para escrever, marcar ou excluir, use a caixa em Vendas > Emails.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
