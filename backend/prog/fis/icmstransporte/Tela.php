<?php

namespace Fx\Prog\Fis\Icmstransporte;

use Fx\Framework\Tela\Base;

/**
 * ICMS Transporte (D196): a alíquota interna e a interestadual por par de UFs, por empresa. Saiu da
 * aba do ICMS (prog/fis/fis002, grid.php: fis002GridIcmsTransporte; form.php: fis002FormICMSTransporte),
 * que agora aponta para cá (fis/icms).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // A mesma do ICMS: backend/menu/entradas.php: ICMS [43].
        return 43;
    }

    public function titulo(): string
    {
        return 'ICMS Transporte';
    }
}
