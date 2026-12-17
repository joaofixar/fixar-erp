<?php

namespace Fx\Prog\Est\Conhecimentosnotas;

use Fx\Framework\Tela\Base;

/**
 * A nota relacionada ao conhecimento (est005GridCadastroNotasRelacionadas, grid.php:332). Só existe
 * como lista filha de est/conhecimentos. A saída liga a nota emitida (form.php:784).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 22;
    }

    public function nome(): string
    {
        return 'Notas';
    }

    public function titulo(): string
    {
        return 'Nota do conhecimento';
    }

    public function exclui(): bool
    {
        return true;
    }
}
