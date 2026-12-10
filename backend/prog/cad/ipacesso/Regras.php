<?php

namespace Fx\Prog\Cad\Ipacesso;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Prog\Cad\Usuarios\Regras as Usuarios;

/** As regras dos usuários ativos; a aba do IP não inclui usuário (o legado não tem Incluir aqui). */
final class Regras extends Usuarios
{
    public const SEM_INCLUSAO = 'Inclua o usuário na lista de Usuários.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $pedido->acaoId === null || $pedido->acaoId === '' ? self::SEM_INCLUSAO : null;
    }
}
