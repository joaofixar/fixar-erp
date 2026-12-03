<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

use PhpParser\Node;

/**
 * Trecho sem desvio no meio: uma sequência de itens e um fim.
 *
 * Tipos de fim:
 *  - salto:   ['alvo' => id]
 *  - cond:    ['expr' => Expr, 'sim' => id, 'nao' => id]
 *  - escolha: ['expr' => Expr, 'casos' => [[Expr|null, id], ...], 'depois' => id|null]
 *  - itera:   ['no' => Foreach_, 'corpo' => id, 'depois' => id]  há próximo elemento?
 *  - retorno, parada, lanca: ['no' => Node]
 *  - folha:   ['qual' => 'break'|'continue', 'nivel' => int]  sai da lista para um laço de fora
 *  - fora:    ['nome' => string]  goto para rótulo de uma lista de fora
 *  - fim:     chegou ao fim da lista
 */
final class Bloco
{
    /** @var Node[] */
    public array $itens = [];

    /** @var array<string,mixed> */
    public array $fim = ['tipo' => 'aberto'];

    /** @var array<string,int> rótulo => bloco, para goto que sai de dentro de um item (foreach, try) */
    public array $extras = [];

    public ?string $rotulo = null;

    public function __construct(public readonly int $id)
    {
    }
}
