<?php

namespace Fx\Prog\Etc\Auditoria;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Auditoria (T162), no lugar da etc007 do legado (src/hardness3/prog/etc/etc007: grid.php:118-182,
 * a geral, e outro.php:8-141, o detalhe). Tela livre: o desenho mora em
 * frontend/src/desktop/livres/etc/auditoria.tsx e os dados vêm de consulta().
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // menu.php: Outros > Auditoria [272].
        return 272;
    }

    public function titulo(): string
    {
        return 'Auditoria';
    }

    public function desenho(): string
    {
        return 'livre';
    }

    public function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'registros' => Registros::listar($contexto, $dados),
            'registro' => Registros::detalhe($contexto, (string) ($dados['id'] ?? '')),
            default => null,
        };
    }
}
