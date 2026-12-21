<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * As regras da ficha da empresa. As de campo vêm de src/hardness3/configuracoes/C004.php; a do
 * C004_Flag_Emitente (C004.php:44) fica com a seção MDF-e (ticket 03).
 */
class Regras extends Base
{
    public const SEM_INCLUSAO = 'A inclusão de empresa ainda é feita no Hardness.';

    public const TIPO_DANFE = 'Selecione Retrato ou Paisagem para o DANFE RTC.';

    public const USAR_DANFE_RTC = 'Selecione se a empresa utiliza o DANFE RTC.';

    /**
     * Só altera. O legado deixa só a conta 63 incluir (cad031/grid.php:58-63), e a inclusão semeia
     * produtos, UFs, C020 e NCMs da empresa nova (CAD031::inserirAposC004), que ainda não vieram.
     */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $pedido->acaoId === null || $pedido->acaoId === '' ? self::SEM_INCLUSAO : null;
    }

    /** C004.php:112 e :115. Só o campo que veio: a edição na célula manda só a Ordem acesso. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $erros = array();
        $campos = $pedido->campos;
        if (array_key_exists('C004_Tipo_DANFE', $campos) && !in_array($campos['C004_Tipo_DANFE'], array('V', 'H'), true)) {
            $erros['C004_Tipo_DANFE'] = self::TIPO_DANFE;
        }
        if (array_key_exists('C004_Flag_Usar_DANFE_RTC', $campos) && !in_array($campos['C004_Flag_Usar_DANFE_RTC'], array('N', 'S'), true)) {
            $erros['C004_Flag_Usar_DANFE_RTC'] = self::USAR_DANFE_RTC;
        }
        return $erros;
    }
}
