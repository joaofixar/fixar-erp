<?php

namespace Fx\Dominio\Fiscal\SpedContribuicoes;

use Fx\Dominio\Fiscal\SpedFiscal\Texto;

/** O crédito por item da conta de energia (C501 e C505) e da de comunicação (D501 e D505). */
final class Creditos
{
    /** Os itens por nota. $conta é a coluna que diz a conta contábil do item. */
    public static function itens(Arquivo $arquivo, array $notas, string $conta): array
    {
        return $arquivo->porNota(
            'SELECT T014_T013_Id AS nota, D006_Flag_Deb_Crd_PIS AS credita_pis, D006_Flag_Deb_Crd_COFINS AS credita_cofins, T014_Valor_Total_Custo AS valor, D006_Base_Calculo_Credito AS credito,'
            . ' T014_Situacao_Tributaria_PIS AS cst_pis, T014_Valor_Base_PIS AS base_pis, T014_Aliquota_PIS AS aliquota_pis, T014_Valor_PIS AS pis,'
            . ' T014_Situacao_Tributaria_COFINS AS cst_cofins, T014_Valor_Base_COFINS AS base_cofins, T014_Aliquota_COFINS AS aliquota_cofins, T014_Valor_COFINS AS cofins, D014_Id AS conta_id, D014_Codigo_Plano_Conta_Fiscal AS conta'
            . " FROM T014 LEFT JOIN T014A ON T014A_T014_Id = T014_Id LEFT JOIN D006 ON D006_Id = T014_D006_Id LEFT JOIN D014 ON D014_Id = $conta WHERE T014_T013_Id IN (%s) ORDER BY T014_Id",
            $notas,
        );
    }

    /** @param array<string, string> $registros o imposto de cada registro */
    public static function linhas(Arquivo $arquivo, array $itens, array $registros): array
    {
        $linhas = array();
        foreach ($registros as $registro => $imposto) {
            foreach ($itens as $item) {
                if ($item['credita_' . $imposto] !== 'S') {
                    continue;
                }
                $linhas[] = Texto::registro(array(
                    $registro, $item['cst_' . $imposto], Texto::decimal($item['valor'], 2), $item['credito'],
                    Texto::decimal($item['base_' . $imposto], 2), Texto::decimal($item['aliquota_' . $imposto], 2), Texto::decimal($item[$imposto], 2), $item['conta'],
                ));
                // No C501 e no C505, o Hardness cita a conta sem a pôr no 0500.
                if ((int) $item['conta_id'] > 0) {
                    $arquivo->contas[$item['conta_id']] = (string) $item['conta'];
                }
            }
        }
        return $linhas;
    }
}
