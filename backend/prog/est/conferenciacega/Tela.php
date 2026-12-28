<?php

namespace Fx\Prog\Est\Conferenciacega;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Conferência cega da expedição: lê o pedido da empresa e os códigos, sem mostrar a quantidade
 * esperada. Concluída, devolve o caminho do faturamento na Expedição nova.
 * O desenho mora em frontend/src/desktop/livres/est/conferenciacega.tsx.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: a mesma permissão da expedição [20].
        return 20;
    }

    public function titulo(): string
    {
        return 'Conferência Cega';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'pedido' => Conferencia::abrir($contexto, (string) ($dados['pedido'] ?? '')),
            'ler' => Conferencia::ler(
                $contexto,
                (string) ($dados['pedido'] ?? ''),
                (string) ($dados['codigo'] ?? ''),
                (string) ($dados['lidas'] ?? ''),
            ),
            default => null,
        };
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $pedido = (string) ($dados['pedido'] ?? $dados['chave'] ?? '');
        return match ($nome) {
            'concluir' => Conferencia::concluir($contexto, $pedido, (string) ($dados['lidas'] ?? '')),
            'cancelar' => Conferencia::cancelar($pedido),
            default => null,
        };
    }
}
