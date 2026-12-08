<?php

namespace Fx\Prog\Fis\Icms;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** As três listas do legado (prog/fis/fis002/grid.php): a mesma consulta, colunas de cada assunto. */
final class Grade implements Parte
{
    private const CASAS = array('colunaCasasDecimais' => 2, 'colunaEditar' => true);
    private const TODOS = array('colunaEditar' => true, 'colunaEditarTodos' => true);

    /** fis002GridIcms (grid.php:10-35). */
    public function definicao(Contexto $contexto): Definicao
    {
        return self::base($contexto)
            ->coluna('D053_Aliquota_ICMS_1', 'ICMS 1', self::CASAS + self::TODOS)
            ->coluna('D053_Aliquota_ICMS_2', 'ICMS 2', self::CASAS + self::TODOS)
            ->coluna('D053_Aliquota_ICMS_Importado', 'ICMS importado 1', self::CASAS + self::TODOS)
            ->coluna('D053_Aliquota_ICMS_Importado_2', 'ICMS importado 2', self::CASAS + self::TODOS)
            ->coluna('D053_Flag_ST', 'ST', self::TODOS)
            ->coluna('D053_ST_ICMS_Interno', 'ICMS Interno', self::CASAS + self::TODOS)
            ->coluna('D053_ST_ICMS_Inter_Estadual', 'ICMS Inter-Estadual', self::CASAS + self::TODOS)
            ->coluna('D053_Inscricao_Estadual_ST', 'Insc. Estadual do Subst. Trib.', array('colunaEditar' => true))
            ->coluna('D053_Percentual_FCP', 'Perc. FCP', self::CASAS)
            ->coluna('D053_Calculo_ST_Por_Dentro', 'ST por dentro?', self::TODOS)
            ->coluna('D053_Calculo_Difal_Por_Dentro', 'Difal por dentro?', self::TODOS)
            ->definicao();
    }

    /** fis002GridIcmsCompra (grid.php:150-170). */
    public static function compras(Contexto $contexto): Definicao
    {
        return self::base($contexto)
            ->coluna('D053_Aliquota_ICMS_Compra', 'ICMS', self::CASAS + self::TODOS)
            ->coluna('D053_Aliquota_ICMS_Importado_Compra', 'ICMS importado', self::CASAS + self::TODOS)
            ->coluna('D053_Flag_ST_Compra', 'ST', self::TODOS)
            ->coluna('D053_ST_ICMS_Interno_Compra', 'ICMS Interno', self::CASAS + self::TODOS)
            ->coluna('D053_ST_ICMS_Inter_Estadual_Compra', 'ICMS Inter-Estadual', self::CASAS + self::TODOS)
            ->coluna('D053_Calculo_ST_Por_Dentro_Compra', 'ST por dentro', array('colunaEditar' => true))
            ->coluna('D053_Percentual_FCP_Compra', 'Perc. FCP', self::CASAS + self::TODOS)
            ->definicao();
    }

    /** fis002GridIcmsImportado (grid.php:241-260). */
    public static function importacao(Contexto $contexto): Definicao
    {
        return self::base($contexto)
            ->coluna('D053_Aliquota_ICMS_Importacao', 'ICMS', self::CASAS + self::TODOS)
            ->coluna('D053_Aliquota_ICMS_Presumido_Importacao', 'ICMS presumido', self::CASAS + self::TODOS)
            ->coluna('D053_Percentual_Reducao_ICMS_Importacao', 'Red. ICMS', self::CASAS + self::TODOS)
            ->coluna('D053_Percentual_Reducao_ICMS_Presumido_Importacao', 'Red. ICMS Presumido', self::CASAS + self::TODOS)
            ->coluna('D053_Aliquota_ICMS_PIS_COFINS_Importacao', 'ICMS PIS/COFINS', self::CASAS + self::TODOS)
            ->coluna('D053_Aliquota_ICMS_Credito_Presumido_Importacao', 'ICMS crédito presumido', self::CASAS)
            ->definicao();
    }

    /** As UFs da empresa atual, pela UF (grid.php:39-44 e o filtro de 53-55). */
    private static function base(Contexto $contexto): Construtor
    {
        return Construtor::de('D018')
            ->juntar('left join D053 on D053_D018_Id=D018_Id')
            ->onde("D053_C004_Id = '" . $contexto->empresa . "'")
            ->ordenar('D018_UF')
            ->coluna('D053_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D018_UF', 'UF')
            ->filtro('D018_UF', 'UF');
    }
}
