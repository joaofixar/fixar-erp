<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** Não há formulário: escrever (Escrita), marcar e excluir (Marcacao) são comandos. */
final class Regras extends Base
{
    public const RECUSA = 'Escreva, marque e exclua os e-mails pelos botões da lista (Estoque > S.R.M., aba Email).';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
