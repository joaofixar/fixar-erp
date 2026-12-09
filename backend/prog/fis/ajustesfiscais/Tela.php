<?php

namespace Fx\Prog\Fis\Ajustesfiscais;

use Fx\Framework\Tela\Base;

/** Os códigos de ajuste por UF (D189), de prog/fis/fis013: a aba Ajustes de Fiscal > Outros. A observação fiscal aponta para um deles. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Outros [254].
        return 254;
    }

    public function titulo(): string
    {
        return 'Ajustes';
    }

    public function tituloEditar(): string
    {
        return 'Ajuste';
    }

    /** O legado apaga pela grade (excluirLinha). */
    public function exclui(): bool
    {
        return true;
    }
}
