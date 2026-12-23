<?php

namespace Fx\Prog\Ven\Pdv;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * PDV: tela livre da venda NFC-e (legado ven015). O desenho mora em
 * frontend/src/desktop/livres/ven/pdv.tsx.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: a mesma permissão do PDV [252].
        return 252;
    }

    public function titulo(): string
    {
        return 'PDV';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'venda' => Venda::ler($contexto),
            'produtos' => Itens::procurar($contexto, $dados),
            'vendedores' => Venda::vendedores($contexto),
            default => null,
        };
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'abrir' => Venda::abrir($contexto),
            'item' => Itens::comando($contexto, $dados),
            'documento' => Venda::documento($contexto, $dados),
            'desconto' => Venda::desconto($contexto, $dados),
            'autorizar' => Venda::autorizar($contexto, $dados),
            'vendedor' => Venda::vendedor($contexto, $dados),
            'cancelar' => Venda::cancelar($contexto),
            default => null,
        };
    }
}
