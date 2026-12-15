<?php

namespace Fx\Prog\Fin\Pagar;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O formulário do título a pagar não grava: ele nasce na entrada de nota ou no fin002, e anda
 * pelos comandos (Comandos.php). Só abre título da empresa (ou de todas, se unificado).
 */
final class Regras extends Base
{
    public const SO_CONSULTA = 'O título nasce na entrada de nota ou no Contas a Pagar do legado; aqui ele se paga, estorna e exclui pelos comandos.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::SO_CONSULTA;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Titulos::titulo($contexto, $id) !== null;
    }
}
