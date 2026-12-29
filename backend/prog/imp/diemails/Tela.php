<?php

namespace Fx\Prog\Imp\Diemails;

use Fx\Framework\Tela\Base;

/** Os e-mails da D.I. (T139, src/hardness3/prog/etc/etc006/grid.php:249-251): lista filha de imp/di. Enviar é da ficha (Di\Email). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'E-mail';
    }

    public function titulo(): string
    {
        return 'E-mail';
    }
}
