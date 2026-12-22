<?php

namespace Fx\Prog\Fis\Bairros;

use Fx\Framework\Tela\Base;

/** Os bairros de uma cidade (D139, fis005GridBairros e fis005FormCadastroBairro): lista filha de fis/cidades. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Cidades [45].
        return 45;
    }

    public function nome(): string
    {
        return 'Bairros';
    }

    public function titulo(): string
    {
        return 'Novo bairro';
    }

    public function tituloEditar(): string
    {
        return 'Bairro';
    }

    public function exclui(): bool
    {
        // O legado tem o excluir da linha (gExcluirLinha, fis005GridBairros).
        return true;
    }
}
