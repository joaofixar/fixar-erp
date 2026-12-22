<?php

namespace Fx\Prog\Fin\Projecaolancamentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** O lançamento nasce no caixa; aqui só se troca a conta, de qualquer empresa, como no legado. */
final class Regras extends Base
{
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return ($pedido->acaoId ?? '') === '' ? 'O lançamento nasce no caixa; aqui só se troca a conta.' : null;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T019_Id FROM T019 WHERE T019_Id = ?', array($id)) : null;
        return is_array($linhas) && $linhas !== array();
    }
}
