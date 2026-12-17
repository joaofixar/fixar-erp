<?php

namespace Fx\Dominio\Fiscal;

/**
 * Por que cada imposto do item saiu como saiu: o motor anota, imposto por imposto, de onde veio
 * cada número (tabela e coluna, regra da NCM, CFOP, empresa) e o que foi descartado. É o que o
 * simulador fiscal mostra e a base dos cenários de ouro (docs/adr/0068). A conta não depende dela:
 * sem trilha, nada é anotado.
 */
final class Trilha
{
    /** @var array<string, list<string>> */
    private array $passos = array();

    public function anota(string $imposto, string $texto): void
    {
        $this->passos[$imposto][] = $texto;
    }

    /** @return array<string, list<string>> imposto => passos, na ordem em que o motor decidiu */
    public function passos(): array
    {
        return $this->passos;
    }
}
