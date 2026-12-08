<?php

namespace Fx\Prog\Fis\Icms;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A ficha da UF: os campos do fis002FormICMS (form.php:13-80) e todos os que as três listas editam,
 * em seções. A UF não muda.
 */
final class Formulario implements Parte
{
    private const SIM_NAO = array('S' => 'Sim', 'N' => 'Não');

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D053', 'D053_Id')
            ->secao('Venda')
            ->escolhaDaBase('D053_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', 'order by D018_UF')
            ->valor('D053_Aliquota_ICMS_1', 'Alíquota ICMS 1')
            ->valor('D053_Percentual_Reducao_ICMS_1', 'Percentual Redução ICMS 1')
            ->valor('D053_Aliquota_ICMS_2', 'Alíquota ICMS 2')
            ->valor('D053_Percentual_Reducao_ICMS_2', 'Percentual Redução ICMS 2')
            ->valor('D053_Aliquota_ICMS_Importado', 'ICMS importado 1')
            ->valor('D053_Aliquota_ICMS_Importado_2', 'ICMS importado 2')
            ->escolha('D053_Flag_ST', 'Subs. Tributária', self::SIM_NAO)
            ->valor('D053_ST_ICMS_Interno', 'ICMS Interno')
            ->valor('D053_ST_ICMS_Inter_Estadual', 'ICMS Inter Estadual')
            ->texto('D053_Inscricao_Estadual_ST', 'Insc. Estadual do Subst. Trib.', array('length' => array(20, 20)))
            ->valor('D053_Percentual_FCP', 'Perc. FCP')
            ->escolha('D053_Calculo_ST_Por_Dentro', 'ST por dentro?', self::SIM_NAO)
            ->escolha('D053_Calculo_Difal_Por_Dentro', 'Difal por dentro?', self::SIM_NAO)
            ->escolha('D053_Flag_Ajusta_MVA', 'Ajusta MVA', self::SIM_NAO)
            ->areaDeTexto('D053_Observacao', 'Observação')
            ->secao('Compra')
            ->valor('D053_Aliquota_ICMS_Compra', 'ICMS')
            ->valor('D053_Aliquota_ICMS_Importado_Compra', 'ICMS importado')
            ->escolha('D053_Flag_ST_Compra', 'ST', self::SIM_NAO)
            ->valor('D053_ST_ICMS_Interno_Compra', 'ICMS Interno')
            ->valor('D053_ST_ICMS_Inter_Estadual_Compra', 'ICMS Inter-Estadual')
            ->escolha('D053_Calculo_ST_Por_Dentro_Compra', 'ST por dentro', self::SIM_NAO)
            ->valor('D053_Percentual_FCP_Compra', 'Perc. FCP')
            ->secao('Importação')
            ->valor('D053_Aliquota_ICMS_Importacao', 'ICMS')
            ->valor('D053_Aliquota_ICMS_Presumido_Importacao', 'ICMS presumido')
            ->valor('D053_Percentual_Reducao_ICMS_Importacao', 'Red. ICMS')
            ->valor('D053_Percentual_Reducao_ICMS_Presumido_Importacao', 'Red. ICMS Presumido')
            ->valor('D053_Aliquota_ICMS_PIS_COFINS_Importacao', 'ICMS PIS/COFINS')
            ->valor('D053_Aliquota_ICMS_Credito_Presumido_Importacao', 'ICMS crédito presumido')
            ->somenteLeitura('D053_D018_Id')
            ->definicao();
    }
}
