<?php

namespace Fx\Dominio\Comex;

/**
 * A data de estoque da D.I. quando quem dá a entrada é a nota dela (VEN003.php:9206). A outra entrada é a do botão
 * da D.I. (Imp\Di\Estoque), com as linhas IMP- no histórico: o que ela já somou a nota não soma de novo.
 *
 * Diferenças: o Hardness soma as duas e não limpa a data ao reabrir, cancelar ou inutilizar a nota, e a D.I. sumiria da OC sem estar no estoque.
 */
final class EstoqueDaDi
{
    /** As linhas da entrada pelo botão que valem; completar com a D.I. ou com o item. */
    private const DO_BOTAO = "SELECT 1 FROM T001 AS ja JOIN T055 ON T055_Id = ja.T001_T055_Id WHERE IFNULL(ja.T001_Flag_Operacao, '') != 'C' AND ja.T001_Descricao_Operacao LIKE 'IMP-%' AND ";

    /** Na consulta sobre T007 e T008: o item da nota da D.I. que já entrou pelo botão. */
    public const JA_ENTROU = 'T007_T075_Id > 0 AND T008_T055_Id > 0 AND EXISTS (' . self::DO_BOTAO . 'ja.T001_T055_Id = T008_T055_Id)';
    /** O custo dele já pesou no médio, ou ele não credita o estoque e não pesa. A entrada feita no Hardness vai sem a marca, e o custo chega pela nota. */
    public const JA_TEM_CUSTO = 'T007_T075_Id > 0 AND T008_T055_Id > 0 AND EXISTS (' . self::DO_BOTAO . "ja.T001_T055_Id = T008_T055_Id AND (ja.T001_Flag_Atualiza_Custo = 'S' OR ja.T001_Flag_Operacao = 'N'))";

    /** Depois de gravar o histórico da nota. @return array{0: string, 1: list<string>} */
    public static function marcar(string $nota): array
    {
        return self::data('CURDATE()', $nota);
    }

    /** Antes de tirar ou cancelar o histórico da nota: só a data que ela pôs. @return array{0: string, 1: list<string>} */
    public static function limpar(string $nota): array
    {
        return self::data('NULL', $nota);
    }

    /** @return array{0: string, 1: list<string>} */
    private static function data(string $valor, string $nota): array
    {
        return array('UPDATE T075 JOIN T007 ON T007_T075_Id = T075_Id SET T075_Data_Estoque = ' . $valor . ' WHERE T007_Id = ?'
            . " AND EXISTS (SELECT 1 FROM T001 WHERE T001_T007_Id = T007_Id AND T001_Flag_Operacao = 'E') AND NOT EXISTS (" . self::DO_BOTAO . 'T055_T075_Id = T075_Id)', array($nota));
    }
}
