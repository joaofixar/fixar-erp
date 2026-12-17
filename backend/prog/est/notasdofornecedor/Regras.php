<?php

namespace Fx\Prog\Est\Notasdofornecedor;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** Só leitura: a nota se inclui pelas notas recebidas. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return 'A nota fiscal recebida ainda se inclui pelo Hardness (Estoque > Notas Fiscais Recebidas).';
    }
}
