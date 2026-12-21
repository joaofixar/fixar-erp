<?php

namespace Fx\Prog\Cad\Avisoperfis;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** Aberta sozinha (sem a rota do aviso), a tela gravaria o perfil sem aviso. */
final class Regras extends Base
{
    public const SEM_AVISO = 'O perfil se grava na ficha do aviso.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return (string) ($pedido->campos['C036_C032_Id'] ?? '') === '' ? self::SEM_AVISO : null;
    }
}
