<?php

namespace Fx\Dominio\Fiscal\SpedContribuicoes;

use Fx\Dominio\Fiscal\SpedFiscal\Texto;

/** Bloco D: os conhecimentos de transporte e as contas de comunicação que dão crédito (bloco_D.php). */
final class BlocoD
{
    public static function linhas(Arquivo $arquivo): array
    {
        // No regime cumulativo o frete e a comunicação não dão crédito (bloco_D.php:58).
        $cumulativo = $arquivo->matriz['C004_Flag_Incidencia_Tributaria'] === '2';
        $ctes = $cumulativo ? array() : self::lerConhecimentos($arquivo);
        $contas = $cumulativo ? array() : self::lerContas($arquivo);
        if ($ctes === array() && $contas === array()) {
            return array('|D001|1|', '|D990|2|');
        }
        // O CT-e de saída e a conta sem item abrem o bloco, mas não saem, como no Hardness.
        $linhas = array(
            '|D001|0|',
            '|D010|' . $arquivo->cnpj . '|',
            ...self::conhecimentos($arquivo, array_filter($ctes, static fn (array $cte): bool => $cte['operacao'] === 'E')),
            ...self::contas($arquivo, array_filter($contas, static fn (array $conta): bool => (int) $conta['itens'] > 0)),
        );
        $linhas[] = '|D990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    private static function valor(mixed $numero): string
    {
        return Texto::decimal($numero, 2);
    }

    /** A transportadora vem pelo CNPJ: cadastrada duas vezes, o conhecimento sai duas vezes (bloco_D.php:94-144). */
    private static function lerConhecimentos(Arquivo $arquivo): array
    {
        return $arquivo->ler(
            'SELECT T084_Flag_Entrada_Saida AS operacao, transportadora.D024_Id AS participante, T084_Modelo AS modelo, T084_Situacao AS situacao, T084_Serie AS serie, T084_Subserie AS subserie, T084_Numero_Conhecimento AS numero,'
            . ' T084_Chave_Acesso_Cte AS chave, T084_Data_Emissao AS emissao, T084_Data_Lancamento AS lancamento, T084_Tipo_Conhecimento AS tipo_cte, T084A_Chave_Acesso_Cte_Original AS original, T084_Valor_Conhecimento AS valor,'
            . ' T084_Indicador_Tipo_Frete AS tipo_frete, T084_Valor_Base_ICMS AS base_icms, T084_Valor_ICMS AS icms, T084_Indicador_Natureza_Frete AS natureza_frete, T084_Base_Calculo_Credito AS credito,'
            . ' D006_Situacao_Tributaria_PIS AS cst_pis, T084_Valor_Base_PIS AS base_pis, T084_Aliquota_PIS AS aliquota_pis, T084_Valor_PIS AS pis,'
            . ' D006_Situacao_Tributaria_COFINS AS cst_cofins, T084_Valor_Base_COFINS AS base_cofins, T084_Aliquota_COFINS AS aliquota_cofins, T084_Valor_COFINS AS cofins, D014_Id AS conta_id, D014_Codigo_Plano_Conta_Fiscal AS conta'
            . ' FROM T084 LEFT JOIN D022 ON D022_Id = T084_D022_Id LEFT JOIN D024 AS transportadora ON transportadora.D024_Cnpj = D022_Cnpj LEFT JOIN D006 ON D006_Id = T084_D006_Id'
            . ' LEFT JOIN T084A ON T084A_T084_Id = T084_Id LEFT JOIN D014 ON D014_Id = IF(T084A_D014_Id > 0, T084A_D014_Id, D006_D014_Id)'
            . " WHERE T084_Data_Lancamento >= ? AND T084_Data_Lancamento <= ? AND T084_C004_Id = ? AND T084_Flag_Cancelado != 'S' AND T084_Numero_Protocolo_Cte > 0"
            . " AND (D006_Flag_Isento_PIS != 'S' OR D006_Flag_Isento_COFINS != 'S') AND T084_Modelo IN ('07', '08', '8B', '09', '10', '11', '26', '27', '57', '67', '63') ORDER BY T084_Id, transportadora.D024_Id",
            $arquivo->dias(),
        );
    }

    /** D100, D101 e D105 (bloco_D.php:146-243). */
    private static function conhecimentos(Arquivo $arquivo, array $ctes): array
    {
        $linhas = array();
        foreach ($ctes as $cte) {
            $arquivo->temDocumento = true;
            if ((int) $cte['participante'] > 0) {
                $arquivo->participantes[$cte['participante']] = true;
            } else {
                $arquivo->pendencias[] = 'O CT-e ' . $cte['numero'] . ' está sem a transportadora no cadastro de clientes e fornecedores.';
            }
            if ((int) $cte['conta_id'] > 0) {
                $arquivo->contas[$cte['conta_id']] = (string) $cte['conta'];
            }
            $valor = self::valor($cte['valor']);
            $linhas[] = Texto::registro(array(
                'D100', '0', '1', $cte['participante'], $cte['modelo'], $cte['situacao'], $cte['serie'], $cte['subserie'], $cte['numero'], $cte['chave'], Texto::data((string) $cte['emissao']), Texto::data((string) $cte['lancamento']),
                // O CT-e não tem desconto. O Hardness escreve aqui o que sobrou do último item do bloco C (bloco_D.php:179).
                $cte['tipo_cte'], $cte['original'], $valor, '0,00', $cte['tipo_frete'], $valor, self::valor($cte['base_icms']), self::valor($cte['icms']), '', '', $cte['conta'],
            ));
            foreach (array('D101' => 'pis', 'D105' => 'cofins') as $registro => $imposto) {
                $linhas[] = Texto::registro(array(
                    $registro, $cte['natureza_frete'], $valor, Texto::codigo($cte['cst_' . $imposto]), $cte['credito'],
                    self::valor($cte['base_' . $imposto]), self::valor($cte['aliquota_' . $imposto]), self::valor($cte[$imposto]), $cte['conta'],
                ));
            }
        }
        return $linhas;
    }

    private static function lerContas(Arquivo $arquivo): array
    {
        return $arquivo->ler(
            "SELECT T013_Id AS id, T013_D024_Id AS participante, IF(T013_Tipo = '7', '21', '22') AS modelo, T013_Serie AS serie, T013_Numero_Nota_Fiscal AS numero, T013_Data_Emissao AS emissao, DATE(" . $arquivo->dataLancada . ') AS entrada,'
            . ' T013_Valor_Total AS total, T013_Valor_Desconto AS desconto, T013_Valor_Total_Produtos AS produtos, SUM(T014_Valor_Base_ICMS / ((100 - T014_Percentual_Reducao_ICMS) / 100)) AS base_sem_reducao,'
            . ' T013_Valor_Despesas_Acessorias AS despesas, T013_Valor_Total_Base_ICMS AS base_icms, T013_Valor_Total_ICMS AS icms, T013_Valor_Total_PIS AS pis, T013_Valor_Total_COFINS AS cofins, T013_Chave_Acesso_Nfe AS chave, COUNT(T014_Id) AS itens'
            . ' FROM T013 LEFT JOIN T013A ON T013A_T013_Id = T013_Id LEFT JOIN T014 ON T014_T013_Id = T013_Id WHERE ' . $arquivo->recebida()
            . " AND T013_Tipo IN ('7', '8') AND (T013_Valor_Total_PIS > 0 OR T013_Valor_Total_COFINS > 0) GROUP BY T013_Id ORDER BY T013_Id",
            $arquivo->horas(),
        );
    }

    /** D500, D501 e D505 (bloco_D.php:245-417). */
    private static function contas(Arquivo $arquivo, array $contas): array
    {
        $itens = Creditos::itens($arquivo, array_column($contas, 'id'), 'IF(T014A_D014_Id > 0, T014A_D014_Id, D006_D014_Id)');
        $linhas = array();
        foreach ($contas as $conta) {
            $arquivo->temDocumento = true;
            $arquivo->participantes[(string) $conta['participante']] = true;
            $linhas[] = Texto::registro(array(
                // O Hardness repete aqui a série e a subsérie do último CT-e (bloco_D.php:291).
                'D500', '0', '1', $conta['participante'], $conta['modelo'], '00', $conta['serie'], '', $conta['numero'], Texto::data(substr((string) $conta['emissao'], 0, 10)), Texto::data((string) $conta['entrada']),
                self::valor($conta['total']), self::valor($conta['desconto']), self::valor($conta['produtos']), self::valor((float) $conta['base_sem_reducao'] - (float) $conta['base_icms']), '0,00',
                self::valor($conta['despesas']), self::valor($conta['base_icms']), self::valor($conta['icms']), '', self::valor($conta['pis']), self::valor($conta['cofins']), $conta['chave'],
            ));
            array_push($linhas, ...Creditos::linhas($arquivo, $itens[$conta['id']] ?? array(), array('D501' => 'pis', 'D505' => 'cofins')));
        }
        return $linhas;
    }
}
