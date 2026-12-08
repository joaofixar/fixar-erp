<?php

namespace Fx\Prog\Cad\Gruposproduto;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * Exclusão: a do framework recusa o registro em uso (Servico\Exclusao). Gravar marca o registro
 * para a Tray reenviar, como o campo oculto D003_Integrado_Tray = 'N' do legado.
 */
final class Regras extends Base
{
    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        return $campo === '' ? array('valores' => array('D003_Integrado_Tray' => 'N')) : array();
    }
}
