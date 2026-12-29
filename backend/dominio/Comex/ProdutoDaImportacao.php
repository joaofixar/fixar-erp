<?php

namespace Fx\Dominio\Comex;

use Fx\Framework\Contexto;

/**
 * O que o produto traz para o item da D.I. e da PO (retornaAliquotas, IMP003.php:2331-2411): os impostos da NCM e o
 * ICMS do estado do porto do documento.
 */
final class ProdutoDaImportacao
{
    private const ICMS = array(
        'Aliquota_ICMS' => 'D053_Aliquota_ICMS_Importacao',
        'Aliquota_ICMS_Presumido' => 'D053_Aliquota_ICMS_Presumido_Importacao',
        'Percentual_Reducao_ICMS' => 'D053_Percentual_Reducao_ICMS_Importacao',
        'Percentual_Reducao_ICMS_Presumido' => 'D053_Percentual_Reducao_ICMS_Presumido_Importacao',
        'Aliquota_ICMS_PIS_COFINS' => 'D053_Aliquota_ICMS_PIS_COFINS_Importacao',
        'Aliquota_ICMS_Credito_Presumido' => 'D053_Aliquota_ICMS_Credito_Presumido_Importacao',
    );

    /** O cadastro do produto (D009_Id) na empresa da sessão, ou null. */
    public static function cadastro(Contexto $contexto, string $produto): ?array
    {
        if (!ctype_digit($produto)) {
            return null;
        }
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_di_produto' AS fx_origem, D001_Id, D001_Codigo_Produto, D001_Descricao_Produto, D001_Descricao_Ingles, D001_Peso_Unitario_Kg, D001_D037_Id, D005_Id,"
            . ' D149_Imposto_Importacao, D149_Importacao_IPI, D149_Importacao_PIS, D149_Importacao_COFINS, D001A_Largura, D001A_Altura, D001A_Comprimento'
            . ' FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D001A ON D001A_D001_Id = D001_Id'
            . ' LEFT JOIN D005 ON D005_Id = D001_D005_Id LEFT JOIN D149 ON D149_D005_Id = D005_Id AND D149_C004_Id = ? WHERE D009_Id = ? AND D009_C004_Id = ?',
            array($contexto->empresa, $produto, $contexto->empresa)
        );
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /**
     * Os campos do item, prontos para a ficha. $item e $documento são as tabelas: T055 e T075 na D.I., T296 e T295 na PO.
     *
     * @param array<string, mixed> $cadastro de cadastro()
     * @return array<string, string>
     */
    public static function campos(Contexto $contexto, array $cadastro, string $item, string $documento, string $id): array
    {
        $numero = static fn (mixed $valor, int $casas = 2): string => number_format((float) $valor, $casas, ',', '.');
        $campos = array(
            $item . '_Peso_Kg_Liquido_Unitario' => $numero($cadastro['D001_Peso_Unitario_Kg'], 6),
            $item . '_D037_Id' => (string) $cadastro['D001_D037_Id'],
            $item . '_D005_Id' => (string) $cadastro['D005_Id'],
            $item . '_Aliquota_Imposto_Importacao' => $numero($cadastro['D149_Imposto_Importacao']),
            $item . '_Aliquota_IPI' => $numero($cadastro['D149_Importacao_IPI']),
            $item . '_Aliquota_PIS' => $numero($cadastro['D149_Importacao_PIS']),
            $item . '_Aliquota_COFINS' => $numero($cadastro['D149_Importacao_COFINS']),
        );
        // Sem porto ou sem a alíquota do estado, fica vazio: o cálculo pede, em vez de tomar 0 por certo.
        return $campos + array_map(static fn (?string $aliquota): string => $aliquota === null ? '' : $numero($aliquota), self::icms($contexto, $item, $documento, $id));
    }

    /** O ICMS do estado do porto do documento, por coluna do item; null onde não há. @return array<string, ?string> */
    public static function icms(Contexto $contexto, string $item, string $documento, string $id): array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_di_icms' AS fx_origem, " . implode(', ', self::ICMS) . ' FROM ' . $documento . ' LEFT JOIN D118 ON D118_Id = ' . $documento . '_D118_Id LEFT JOIN D018 ON D018_UF = D118_Estado'
            . ' LEFT JOIN D053 ON D053_D018_Id = D018_Id AND D053_C004_Id = ' . $documento . '_C004_Id WHERE ' . $documento . '_Id = ? AND ' . $documento . '_C004_Id = ?',
            array($id, $contexto->empresa)
        );
        $icms = array();
        foreach (self::ICMS as $campo => $coluna) {
            $icms[$item . '_' . $campo] = is_array($linhas) ? ($linhas[0][$coluna] ?? null) : null;
        }
        return $icms;
    }
}
