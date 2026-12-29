<?php

namespace Fx\Prog\Imp\Quotation;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\SaldoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Po\Regras as DaPo;

/** O cabeçalho da Quotation (imp004FormDi, imp004/form.php:16-300) e a exclusão dela pela lista (grid.php:22). */
final class Regras extends DaPo
{
    public const COM_PO = 'A Quotation já gerou PO e não se exclui. Exclua antes os itens dela na PO.';

    protected const COMPRA = Compra::Quotation;

    /**
     * A empresa, o comprador, a observação padrão e o grupo só dela. O que soma no custo segue para a PO e a D.I., como
     * na PO nova. Diferença: o grupo é o próprio id, e não o maior mais um, que duas inclusões ao mesmo tempo repetiriam.
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array(
            'UPDATE T293 SET T293_C004_Id = ' . $contexto->empresa . ', T293_C007_Id = IF(IFNULL(T293_C007_Id, 0) > 0, T293_C007_Id, ' . $contexto->usuario . '), T293_Grupo = T293_Id,'
            . " T293_Important_Remark = IF(IFNULL(T293_Important_Remark, '') != '', T293_Important_Remark, (SELECT C004_Observao_Cotation FROM C004 WHERE C004_Id = " . $contexto->empresa . ')),'
            . " T293_Somar_PIS_Custo = 'S', T293_Somar_COFINS_Custo = 'S', T293_Somar_Seguro_Custo = 'S', T293_Somar_AFRMM_Custo = 'S'"
            . ' WHERE T293_Id = ' . $id,
        );
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array();
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        $naPo = $contexto->banco?->consultar("SELECT 'fx_quotation_na_po' AS fx_origem, T296_Id FROM T296 JOIN T294 ON T294_Id = T296_T294_Id WHERE T294_T293_Id = ? LIMIT 1", array($id));
        return $naPo === array() ? null : self::COM_PO;
    }

    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return array(
            SaldoDaQuotation::devolverAOc('T294_T293_Id = ' . (int) $id),
            'DELETE FROM T299 WHERE T299_T293_Id = ' . (int) $id,
            'DELETE FROM T294 WHERE T294_T293_Id = ' . (int) $id,
        );
    }
}
