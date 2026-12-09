<?php

namespace Fx\Prog\Fis\Regrasvenda;

use Fx\Framework\Tela\Base;

/** As regras de CFOP de venda (D137), de prog/fis/fis001: a aba Regras venda da CFOP (tab.php). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: CFOP [41].
        return 41;
    }

    public function titulo(): string
    {
        return 'Regras CFOP venda';
    }

    public function tituloEditar(): string
    {
        return 'Regra CFOP venda';
    }

    /** O legado apaga pela grade (excluirLinha). */
    public function exclui(): bool
    {
        return true;
    }
}
