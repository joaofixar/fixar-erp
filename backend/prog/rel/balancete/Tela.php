<?php

namespace Fx\Prog\Rel\Balancete;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Relatório Balancete (prog/rel/fin/grid.php:988, C029 162), com a Inadimplência ao lado. Só
 * leitura. O legado punha tipo, grupo e conta na mesma lista; aqui cada nível é uma aba, para a
 * ordem e o rodapé da grade valerem. O menu ainda abre os Relatórios do Hardness.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // rel/menu/menu.php:61.
        return 162;
    }

    public function nome(): string
    {
        return 'Realizado';
    }

    public function titulo(): string
    {
        return 'Balancete';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array(
            'grupo' => 'Realizado por grupo',
            'tipo' => 'Realizado por tipo',
            'realizar' => 'A realizar',
            'realizarGrupo' => 'A realizar por grupo',
            'realizarTipo' => 'A realizar por tipo',
            'inadimplencia' => array('rotulo' => 'Inadimplência', 'tela' => 'rel/inadimplencia'),
        );
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'grupo' => Grade::realizado($contexto, 'grupo'),
            'tipo' => Grade::realizado($contexto, 'tipo'),
            'realizar' => Grade::aRealizar($contexto, 'conta'),
            'realizarGrupo' => Grade::aRealizar($contexto, 'grupo'),
            'realizarTipo' => Grade::aRealizar($contexto, 'tipo'),
            default => null,
        };
    }
}
