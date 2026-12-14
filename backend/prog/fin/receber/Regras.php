<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O formulário do título não grava: ele nasce na nota (VEN012::gerarNFContas) ou no fin001, e
 * anda pelos comandos (Comandos.php). Só abre título da empresa.
 */
final class Regras extends Base
{
    public const SO_CONSULTA = 'O título nasce na nota ou no Contas a Receber do legado; aqui ele se baixa, estorna e cancela pelos comandos.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::SO_CONSULTA;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Titulos::titulo($contexto, $id) !== null;
    }
}
