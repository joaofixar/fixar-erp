<?php

namespace Fx\Prog\Est\Cotacoesanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public const RECUSA = 'A cotação entra na análise pelo comando Enviar para análise da ficha.';

    /** A cotação da empresa que está em análise, como a lista (Grade.php). */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT 1 FROM T218 WHERE T218_Id = ' . $id . ' AND T218_C004_Id = ' . $contexto->empresa
            . " AND T218_Flag_Perdido != 'S' AND T218_Flag_Status_Liberacao = '1'") : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::RECUSA;
    }
}
