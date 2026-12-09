<?php

namespace Fx\Prog\Fis\Observacoesfiscais;

use Fx\Framework\Tela\Base;

/** As observações fiscais (D188), de prog/fis/fis013: a aba Observações Fiscais de Fiscal > Outros. A CFOP escolhe uma delas. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Outros [254].
        return 254;
    }

    public function titulo(): string
    {
        return 'Observações Fiscais';
    }

    public function tituloEditar(): string
    {
        return 'Observação Fiscal';
    }

    /** O legado apaga pela grade (excluirLinha). */
    public function exclui(): bool
    {
        return true;
    }
}
