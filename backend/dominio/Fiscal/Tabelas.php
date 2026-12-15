<?php

namespace Fx\Dominio\Fiscal;

/**
 * As tabelas de um documento de venda: o orçamento (T003, itens T004 e T004A) ou o pedido
 * (T005, itens T006 e T006A).
 */
final class Tabelas
{
    private function __construct(
        public readonly bool $pedido,
        public readonly string $doc,
        public readonly string $item,
        public readonly string $extra,
    ) {
    }

    public static function de(string $tipo): self
    {
        return $tipo === 'pedido'
            ? new self(true, 'T005', 'T006', 'T006A')
            : new self(false, 'T003', 'T004', 'T004A');
    }
}
