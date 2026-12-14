<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A tela ainda só lê: incluir e editar a nota seguem no Hardness. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return 'A nota fiscal recebida ainda se inclui pelo Hardness (Estoque > Notas Fiscais Recebidas).';
    }
}
