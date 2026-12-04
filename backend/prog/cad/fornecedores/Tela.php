<?php

namespace Fx\Prog\Cad\Fornecedores;

use Fx\Prog\Cad\D024\Papel;
use Fx\Prog\Cad\D024\TelaDoPapel;

/**
 * Fornecedores: quem vende para a Fixar. Os registros da D024 com D024_Flag_Fornecedor = S.
 */
final class Tela extends TelaDoPapel
{
    public function papel(): Papel
    {
        return Papel::fornecedor();
    }

    public function permissao(): ?int
    {
        // shortcut: a C029 1 (Cliente/Fornecedor) do cad001, até cada tela ganhar a sua.
        return 1;
    }
}
