<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O Incluir da lista abre o orçamento novo. A recusa de um documento (pedido já gerado,
 * pedido fora de Pendente) fica no comando, com a razão no botão.
 */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return null;
    }
}
