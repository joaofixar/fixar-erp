<?php

namespace Fx\Prog\Rel\Analiticocompras;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Rel\Analitico;
use Fx\Prog\Rel\Mensal;

/**
 * As compras por fornecedor (Analitico). Diferente do legado: a nota do último dia do período entra
 * no total (T013_Data_Emissao tem hora, e lá o total para na meia-noite, grid.php:1308).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::fornecedor($contexto, false);
    }

    public static function fornecedor(Contexto $contexto, bool $quantidade): Definicao
    {
        $fornecedores = static fn (): Construtor => Mensal::fornecedores($contexto, Analitico::COMPRAS['periodo']);
        return Analitico::pessoa($contexto, Analitico::COMPRAS, $fornecedores, $quantidade);
    }
}
