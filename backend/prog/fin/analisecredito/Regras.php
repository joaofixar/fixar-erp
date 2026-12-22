<?php

namespace Fx\Prog\Fin\Analisecredito;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** A análise não inclui pedido; os comandos só valem para o que está na fila. */
final class Regras extends Base
{
    public const NAO_INCLUI = 'O pedido chega aqui pelo Liberar para Expedição.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return self::NAO_INCLUI;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        return Credito::pertence($contexto, $id);
    }

    public function pertenceNaAba(Contexto $contexto, string $id, string $aba): bool
    {
        return $aba === Notas::ABA ? Notas::pertence($contexto, $id) : $this->pertence($contexto, $id);
    }
}
