<?php

namespace Fx\Prog\Fis\Cidades;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    /** A coluna é int(7): sem o modo estrito, a base gravaria 0 no lugar das letras, e o código vai na NF-e. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $ibge = trim((string) ($pedido->campos['D020_Codigo_IBGE'] ?? ''));
        return $ibge === '' || ctype_digit($ibge) ? array() : array('D020_Codigo_IBGE' => 'Informe só os números do código IBGE.');
    }
}
