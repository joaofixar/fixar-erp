<?php

namespace Fx\Prog\Crm\Crm;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * A bancada do C.R.M. antigo (crm001, menu Vendas > C.R.M. [104]). Tela livre: as abas
 * saem de consulta/bancada, cada uma com a C029 que o Hardness já exige
 * (src/hardness3/prog/crm/crm001/tab.php:52-57). O menu continua no Hardness até o ticket 05.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Vendas > C.R.M. [104].
        return 104;
    }

    public function titulo(): string
    {
        return 'C.R.M.';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'bancada' => Bancada::abas($contexto),
            'painel' => $contexto->pode(121) ? Painel::ler($contexto, (string) ($dados['cliente'] ?? '')) : null,
            'resumo' => Resumo::ler($contexto),
            default => null,
        };
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'abrir' => Recentes::abrir($contexto, $dados),
            'fechar' => Recentes::fechar($contexto, $dados),
            default => null,
        };
    }
}
