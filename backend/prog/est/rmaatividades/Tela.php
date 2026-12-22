<?php

namespace Fx\Prog\Est\Rmaatividades;

use Fx\Framework\Tela\Base;

/**
 * Atividades do chamado de RMA (etc017ContentAtividadesT182, src/hardness3/prog/etc/etc017/content.php:184).
 * A lista é da ficha do chamado (est/rma, Tela::filhas). A permissão é a do RMA.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 98;
    }

    public function nome(): string
    {
        return 'Atividades';
    }

    public function titulo(): string
    {
        return 'Atividade';
    }
}
