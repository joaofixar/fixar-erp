<?php

namespace Fx\Prog\Est\Terceiros;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/** Participante (est003TabParticipante, src/hardness3/prog/est/est003/tab.php:232-238). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 110;
    }

    public function nome(): string
    {
        return 'Estoque de Terceiros';
    }

    public function titulo(): string
    {
        return 'Participante';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array(
            'em' => 'Estoque em Terceiros',
        );
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::lista($contexto, 2, 'Estoque de Terceiros');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return $nome === 'em' ? Grade::lista($contexto, 1, 'Estoque em Terceiros') : null;
    }
}
