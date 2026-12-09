<?php

namespace Fx\Prog\Fis\Regrascompra;

use Fx\Framework\Tela\Base;

/** As regras de CFOP de compra (D145), de prog/fis/fis001: a aba Regras compra da CFOP (tab.php). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: CFOP [41].
        return 41;
    }

    public function titulo(): string
    {
        return 'Regras CFOP compra';
    }

    public function tituloEditar(): string
    {
        return 'Regra CFOP compra';
    }

    /** O legado apaga pela grade (excluirLinha). */
    public function exclui(): bool
    {
        return true;
    }
}
