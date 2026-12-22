<?php

namespace Fx\Prog\Rel\Analiticovendas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Rel\Analitico;
use Fx\Prog\Rel\Mensal;

/**
 * As vendas por cliente (Analitico). Em quantidade o cliente vem uma vez, sem a CFOP: no legado ele
 * se repete a cada nota (grid.php:1409).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::cliente($contexto, false);
    }

    public static function cliente(Contexto $contexto, bool $quantidade): Definicao
    {
        // As duas abas recortam os clientes de um jeito, como no legado (grid.php:1066 e :1414).
        $clientes = static fn (): Construtor => Mensal::clientes($contexto, $quantidade ? "= 'A'" : "<> 'I'", Analitico::VENDAS['periodo']);
        return Analitico::pessoa($contexto, Analitico::VENDAS, $clientes, $quantidade);
    }
}
