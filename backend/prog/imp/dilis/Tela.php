<?php

namespace Fx\Prog\Imp\Dilis;

use Fx\Framework\Tela\Base;

/**
 * As licenças de importação da D.I. (T270, imp003GridLI e imp003FormCadastroLI, src/hardness3/prog/imp/imp003): lista
 * filha de imp/di. O arquivo delas sai pela ficha da D.I. (Di\ArquivoDaLi).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'L.I.';
    }

    public function titulo(): string
    {
        return 'Nova L.I.';
    }

    public function tituloEditar(): string
    {
        return 'L.I. da D.I.';
    }

    public function exclui(): bool
    {
        return true;
    }
}
