<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * Nesta leva o C.R.M. só lê: o Incluir da lista fica desabilitado com o motivo, e nada grava.
 * Gravar entra com as regras do ven001 e do ven002 confirmadas no Hardness (.scratch/crm/).
 */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return 'A inclusão e a edição ainda não estão no desktop novo.';
    }
}
