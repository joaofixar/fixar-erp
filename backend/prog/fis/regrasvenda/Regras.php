<?php

namespace Fx\Prog\Fis\Regrasvenda;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** As regras da D137: a CFOP existente (D137.php:2) está no Formulario; aqui, as UFs da FIS001. */
final class Regras extends Base
{
    /** FIS001::verificaCampoEstados (FIS001.php:13-29): cada sigla separada por vírgula tem de estar na D018. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $estados = trim((string) ($pedido->campos['D137_Estados_Especificos'] ?? ''));
        if ($estados === '' || $contexto->banco === null) {
            return array();
        }
        $siglas = array_unique(explode(',', $estados));
        $linhas = $contexto->banco->consultar(
            'SELECT COUNT(DISTINCT D018_UF) AS achadas FROM D018 WHERE D018_UF IN (' . implode(',', array_map(array(Literal::class, 'texto'), $siglas)) . ')'
        );
        if ((int) ($linhas[0]['achadas'] ?? 0) === count($siglas)) {
            return array();
        }
        return array('D137_Estados_Especificos' => 'Preencha com as siglas dos estados separadas por vírgulas, ex: PR,SC,RS.');
    }
}
