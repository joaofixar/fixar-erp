<?php

namespace Fx\Prog\Est\Srm;

use Fx\Framework\Tela\Base;

/**
 * S.R.M. no desktop novo (srm001 do Hardness, menu Estoque > S.R.M. [181]). A lista principal é a
 * de fornecedores (Grade.php). A faixa ganha as telas de compra conforme migram
 * (.scratch/srm/spec.md); até lá, o S.R.M. do Hardness segue no menu ao lado.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Estoque > S.R.M. [181].
        return 181;
    }

    public function nome(): string
    {
        return 'S.R.M.';
    }

    public function titulo(): string
    {
        return 'Fornecedor';
    }
}
