<?php

namespace Fx\Prog\Rel;

use Fx\Framework\Tela\Base;

/** O relatório lê muito de uma vez: a consulta que demora é interrompida, para não pesar no banco. */
abstract class Relatorio extends Base
{
    public function tempoLimite(): int
    {
        return 30;
    }
}
