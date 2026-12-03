<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeAbstract;

/**
 * Marca, dentro de um bloco, o ponto em que um foreach avalia a expressão
 * que vai percorrer. O teste de "há próximo" é o fim `itera` do bloco seguinte.
 */
final class InicioForeach extends NodeAbstract
{
    public Expr $expr;

    public function __construct(public readonly Stmt\Foreach_ $no)
    {
        parent::__construct($no->getAttributes());
        $this->expr = $no->expr;
    }

    public function getSubNodeNames(): array
    {
        return ['expr'];
    }

    public function getType(): string
    {
        return 'Fixar_InicioForeach';
    }
}
