<?php

namespace Fx\Dominio\Fiscal\SpedContribuicoes;

use Fx\Dominio\Fiscal\SpedFiscal\Texto;

/**
 * Bloco M: a apuração de PIS e COFINS (bloco_M.php), pelas notas da T007. O crédito vem só das notas de entrada que
 * a empresa emitiu e não é descontado, como no Hardness. O que não bate com os documentos vira aviso.
 */
final class BlocoM
{
    private const DAS_NOTAS = ' FROM T008 INNER JOIN T007 ON T007_Id = T008_T007_Id LEFT JOIN T007A ON T007A_T007_Id = T007_Id';
    private const DA_ENTRADA = " AND T007_Flag_Entrada_Saida = 'E'";
    private const DA_SAIDA = " AND T007_Flag_Entrada_Saida = 'S'";
    private const CST_DA_ENTRADA = "('01', '02', '03', '04', '05', '06', '08', '09', '99')";
    private const TIPO_DE_CREDITO = array('D' => '1', 'F' => '2', 'I' => '3');
    /** Os códigos de contribuição que entram no total não cumulativo (bloco_M.php:354). */
    private const NAO_CUMULATIVA = array('01', '02', '03', '04', '32', '71');
    private const RECEITA = array('PIS' => '691201', 'COFINS' => '585601');
    private const ALIQUOTA_BASICA = array('PIS' => '1.65', 'COFINS' => '7.60');
    /** Nos documentos já escritos: o campo do CST, o da base e o do valor. */
    private const NOS_DOCUMENTOS = array(
        'PIS' => array('A170' => array(9, 10, 12), 'C170' => array(25, 26, 30), 'C175' => array(5, 6, 10), 'C501' => array(2, 5, 7), 'D101' => array(4, 6, 8), 'D501' => array(2, 5, 7)),
        'COFINS' => array('A170' => array(13, 14, 16), 'C170' => array(31, 32, 36), 'C175' => array(11, 12, 16), 'C505' => array(2, 5, 7), 'D105' => array(4, 6, 8), 'D505' => array(2, 5, 7)),
    );

    /** @param list<string> $documentos as linhas dos blocos A, C e D */
    public static function linhas(Arquivo $arquivo, array $documentos): array
    {
        $movimento = $arquivo->ler(
            'SELECT 1 AS movimento_m FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id WHERE ' . Arquivo::emitida() . ' AND T007_Numero_Protocolo_Nfe > 0 LIMIT 1',
            $arquivo->dias(),
        ) !== array();
        $linhas = array($movimento ? '|M001|0|' : '|M001|1|');
        $cumulativo = $arquivo->matriz['C004_Flag_Incidencia_Tributaria'] === '2';
        foreach (array('PIS', 'COFINS') as $imposto) {
            $credito = 0.0;
            $base = 0.0;
            if ($movimento) {
                if (!$cumulativo) {
                    array_push($linhas, ...self::creditos($arquivo, $imposto, $credito));
                }
                array_push($linhas, ...self::contribuicoes($arquivo, $imposto, $base));
                if (!$cumulativo) {
                    array_push($linhas, ...self::isentas($arquivo, $imposto));
                }
            }
            self::conferir($arquivo, $imposto, $documentos, $base, $credito, $cumulativo);
        }
        $linhas[] = '|M990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    private static function valor(mixed $numero): string
    {
        return Texto::decimal($numero, 2);
    }

    /** O valor da primeira linha do grupo: o Hardness agrupa sem dizer qual. */
    private static function primeiro(string $coluna): string
    {
        return "SUBSTRING_INDEX(GROUP_CONCAT($coluna ORDER BY T008_Id), ',', 1)";
    }

    /** M100 e M105, ou M500 e M505, e à parte os do CST 51 (bloco_M.php:70-268 e 510-696). */
    private static function creditos(Arquivo $arquivo, string $imposto, float &$total): array
    {
        $pis = $imposto === 'PIS';
        [$registro, $detalhe, $zero] = $pis ? array('M100', 'M105', '0') : array('M500', 'M505', '0,00');
        $cumulativa = $arquivo->matriz['C004_Flag_Incidencia_Tributaria'] === '3' ? '0,00' : '';
        $cst = 'T008_Situacao_Tributaria_' . $imposto;
        $filtro = ' LEFT JOIN D006 ON D006_Id = T007_D006_Id WHERE ' . Arquivo::emitida() . self::DA_ENTRADA . " AND $cst IN " . self::CST_DA_ENTRADA;
        $grupos = $arquivo->ler(
            "SELECT D006_Flag_Estado AS estado, $cst AS cst_da_entrada, " . self::primeiro('T008_Aliquota_' . $imposto) . " AS aliquota, SUM(T008_Quantidade) AS quantidade, SUM(T008_Valor_Base_$imposto) AS base, SUM(T008_Valor_Total_Preco_Sem_Desconto) AS bruto"
            . self::DAS_NOTAS . $filtro . ' GROUP BY estado, cst_da_entrada ORDER BY estado, cst_da_entrada',
            $arquivo->dias(),
        );
        // Só pelo estado: com mais de um CST no estado, cada crédito repete o detalhe de todos (bloco_M.php:131-150).
        $detalhes = array();
        foreach ($arquivo->ler(
            'SELECT D006_Flag_Estado AS estado, T008_Flag_Base_Calculo AS base_calculo, ' . self::primeiro($cst) . " AS cst, SUM(T008_Valor_Base_$imposto) AS base" . self::DAS_NOTAS . $filtro . ' GROUP BY estado, base_calculo ORDER BY estado, base_calculo',
            $arquivo->dias(),
        ) as $linha) {
            $base = self::valor($linha['base']);
            // O CST do M105 sai vazio, porque o Hardness lê uma variável que não existe (bloco_M.php:160).
            // No M505, ele repete a base do PIS nos dois últimos valores (bloco_M.php:588); aqui é a da COFINS.
            $detalhes[$linha['estado']][] = Texto::registro(array($detalhe, $linha['base_calculo'], $pis ? '' : $linha['cst'], $base, $cumulativa, $base, $base, '', '', ''));
        }
        // Na COFINS, o Hardness para no primeiro grupo, porque o laço de dentro troca a variável do de fora (bloco_M.php:585).
        $linhas = array();
        foreach ($grupos as $grupo) {
            // O CST 03, por quantidade, só é tratado no PIS (bloco_M.php:99-104).
            $quantidade = $pis && $grupo['cst_da_entrada'] === '03' ? (float) $grupo['quantidade'] : 0.0;
            $porUnidade = $quantidade > 0 ? (float) $grupo['aliquota'] * (float) $grupo['bruto'] / 100 : 0.0;
            $credito = $quantidade > 0 ? $quantidade * $porUnidade : (float) $grupo['base'] * (float) $grupo['aliquota'] / 100;
            $total += $credito;
            $tipo = self::TIPO_DE_CREDITO[$grupo['estado']] ?? null;
            $linhas[] = Texto::registro(array(
                $registro, $tipo === null ? '' : $tipo . $grupo['cst_da_entrada'], '0', self::valor($grupo['base']), self::valor($grupo['aliquota']), self::valor($quantidade), self::valor($porUnidade),
                self::valor($credito), $zero, $zero, $zero, self::valor($credito), '0', self::valor($credito), $zero,
            ));
            array_push($linhas, ...($detalhes[$grupo['estado']] ?? array()));
        }
        $do51 = $arquivo->ler(
            "SELECT D006_Base_Calculo_Credito AS natureza, SUM(T008_Valor_Base_$imposto) AS base_do_51" . self::DAS_NOTAS . ' LEFT JOIN D006 ON D006_Id = T008_D006_Id WHERE ' . Arquivo::emitida() . self::DA_ENTRADA
            . " AND $cst = '51' AND T008_Aliquota_$imposto = " . self::ALIQUOTA_BASICA[$imposto] . ' GROUP BY natureza ORDER BY natureza',
            $arquivo->dias(),
        );
        if ($do51 !== array()) {
            $base = array_sum(array_map(floatval(...), array_column($do51, 'base_do_51')));
            $credito = round($base * (float) self::ALIQUOTA_BASICA[$imposto] / 100, 2);
            $total += $credito;
            $linhas[] = Texto::registro(array(
                $registro, '201', '0', self::valor($base), self::valor(self::ALIQUOTA_BASICA[$imposto]), '', '', self::valor($credito), $zero, $zero, $zero, self::valor($credito), '1', '0,00', self::valor($credito),
            ));
            foreach ($do51 as $linha) {
                $base = self::valor($linha['base_do_51']);
                $linhas[] = Texto::registro(array($detalhe, $linha['natureza'], '51', $base, $cumulativa, $base, $base, '', '', ''));
            }
        }
        return $linhas;
    }

    /** M200, M205 e M210, ou M600, M605 e M610 (bloco_M.php:270-443 e 698-857). */
    private static function contribuicoes(Arquivo $arquivo, string $imposto, float &$total): array
    {
        [$consolidado, $porReceita, $detalhe] = $imposto === 'PIS' ? array('M200', 'M205', 'M210') : array('M600', 'M605', 'M610');
        // O Hardness põe também o CST 04 no M610, sem o código da contribuição, que é obrigatório; ele já sai no M800.
        $saidas = $arquivo->ler(
            "SELECT T008_Situacao_Tributaria_$imposto AS cst, T008_Aliquota_$imposto AS aliquota, SUM(T008_Valor_Total_Preco_Sem_Desconto) AS bruto, SUM(T008_Valor_Base_$imposto) AS base, SUM(T008_Valor_$imposto) AS valor,"
            . ' SUM(T008_Quantidade) AS quantidade, SUM(T008_Valor_Total_Custo_Final) AS custo_final' . self::DAS_NOTAS . ' WHERE ' . Arquivo::emitida() . self::DA_SAIDA
            . " AND T008_Situacao_Tributaria_$imposto IN ('01', '02', '03', '05') GROUP BY cst, aliquota ORDER BY cst, aliquota",
            $arquivo->dias(),
        );
        $regime = $arquivo->matriz['C004_Flag_Incidencia_Tributaria'];
        $detalhes = array();
        $apurada = $naoCumulativa = $dasNotas = 0.0;
        foreach ($saidas as $saida) {
            $codigo = self::codigo($imposto, (string) $saida['cst'], (string) $regime, (float) $arquivo->matriz['C004_Percentual_' . $imposto]);
            $porQuantidade = $saida['cst'] === '03';
            $base = self::valor($saida['base']);
            $quantidade = $porQuantidade || $codigo === '32' ? self::valor((float) $saida['quantidade'] > 0 ? (float) $saida['base'] / (float) $saida['quantidade'] : 0) : '';
            $porUnidade = (float) $saida['custo_final'] * (float) $saida['aliquota'] / 100;
            // No CST 03, o PHP multiplica só a parte inteira da quantidade, que já está em texto (bloco_M.php:316).
            $contribuicao = $porQuantidade ? (int) $quantidade * $porUnidade : round((float) $saida['base'] * (float) $saida['aliquota'] / 100, 2);
            $apurada += $contribuicao;
            $dasNotas += (float) $saida['valor'];
            $total += $porQuantidade ? 0 : (float) $saida['base'];
            if (in_array($codigo, self::NAO_CUMULATIVA, true)) {
                $naoCumulativa += $contribuicao;
            }
            $detalhes[] = Texto::registro(array(
                $detalhe, $codigo, self::valor($saida['bruto']), $base, '0,00', '0,00', $base, $porQuantidade ? '' : self::valor($saida['aliquota']), $quantidade, $porQuantidade ? self::valor($porUnidade) : '',
                self::valor($contribuicao), '0,00', '0,00', '0,00', '0,00', self::valor($contribuicao),
            ));
        }
        $cumulativa = $regime === '2' ? $dasNotas : 0.0;
        $aRecolher = $regime === '2' ? 0.0 : $naoCumulativa;
        // Um real de folga: o cumulativo soma o valor das notas, e o detalhe arredonda o total.
        if ($apurada - $aRecolher - $cumulativa > 1) {
            $arquivo->pendencias[] = 'A contribuição de ' . $imposto . ' apurada (' . self::valor($apurada) . ') não entrou toda no total a recolher (' . self::valor($aRecolher + $cumulativa) . ').';
        }
        $linhas = array(Texto::registro(array(
            $consolidado, self::valor($naoCumulativa), '0,00', '0,00', self::valor($naoCumulativa), '0,00', '0,00', self::valor($aRecolher),
            self::valor($cumulativa), '0,00', '0,00', self::valor($cumulativa), self::valor($aRecolher + $cumulativa),
        )));
        if ($aRecolher > 0 || $cumulativa > 0) {
            $linhas[] = Texto::registro(array($porReceita, $aRecolher > 0 ? '08' : '12', self::RECEITA[$imposto], self::valor($aRecolher > 0 ? $aRecolher : $cumulativa)));
        }
        return array(...$linhas, ...$detalhes);
    }

    /** O código da contribuição pelo CST, pelo regime e pelo percentual da empresa (bloco_M.php:953-987 e 1014-1048). */
    private static function codigo(string $imposto, string $cst, string $regime, float $percentual): string
    {
        return match ($cst) {
            '01' => $regime === '1' || ($regime === '3' && $percentual === (float) self::ALIQUOTA_BASICA[$imposto]) ? '01' : '51',
            '05' => $percentual === ($imposto === 'PIS' ? 0.65 : 3.0) ? '31' : '32',
            default => ($regime === '2' ? '5' : '0') . $cst[1],
        };
    }

    /** M400 e M410, ou M800 e M810: a receita sem contribuição, com a conta do primeiro item (bloco_M.php:446-508 e 859-922). */
    private static function isentas(Arquivo $arquivo, string $imposto): array
    {
        // No PIS, a conta vem da natureza de operação da nota; na COFINS, da do item.
        [$registro, $detalhe, $natureza] = $imposto === 'PIS' ? array('M400', 'M410', 'T007_D006_Id') : array('M800', 'M810', 'T008_D006_Id');
        $cst = 'T008_Situacao_Tributaria_' . $imposto;
        $linhas = array();
        foreach ($arquivo->ler(
            "SELECT cst, total, D014_Id AS conta_id, D014_Codigo_Plano_Conta_Fiscal AS conta FROM (SELECT $cst AS cst, SUM(T008_Valor_Total_Preco_Sem_Desconto) AS total,"
            . ' ' . self::primeiro('IF(T008A_D014_Id > 0, T008A_D014_Id, IFNULL(D006_D014_Id, 0))') . ' AS conta_do_item' . self::DAS_NOTAS . " LEFT JOIN T008A ON T008A_T008_Id = T008_Id LEFT JOIN D006 ON D006_Id = $natureza WHERE "
            . Arquivo::emitida() . self::DA_SAIDA . " AND ($cst IN ('04', '06', '07', '08', '09') OR ($cst = '05' AND T008_Aliquota_$imposto = 0)) GROUP BY cst) AS receitas LEFT JOIN D014 ON D014_Id = conta_do_item ORDER BY cst",
            $arquivo->dias(),
        ) as $receita) {
            if ((int) $receita['conta_id'] > 0) {
                $arquivo->contas[$receita['conta_id']] = (string) $receita['conta'];
            }
            $linhas[] = Texto::registro(array($registro, $receita['cst'], self::valor($receita['total']), $receita['conta'], ''));
            $linhas[] = Texto::registro(array($detalhe, $receita['cst'] === '04' ? '' : '999', self::valor($receita['total']), $receita['conta'], ''));
        }
        return $linhas;
    }

    /** Avisa onde a apuração do Hardness não é a soma dos documentos do próprio arquivo. */
    private static function conferir(Arquivo $arquivo, string $imposto, array $documentos, float $base, float $credito, bool $cumulativo): void
    {
        $baseDosDocumentos = $creditoDosDocumentos = 0.0;
        $saida = false;
        foreach ($documentos as $linha) {
            $campos = explode('|', $linha);
            // A nota diz se os itens abaixo dela são de saída; a conta e o CT-e são sempre entrada.
            if (in_array($campos[1], array('A100', 'C100', 'C500', 'D100', 'D500'), true)) {
                $saida = in_array($campos[1], array('A100', 'C100'), true) && $campos[2] === '1';
            }
            [$cst, $campoBase, $campoValor] = self::NOS_DOCUMENTOS[$imposto][$campos[1]] ?? array(0, 0, 0);
            if ($saida && in_array($campos[$cst], array('01', '02', '05'), true)) {
                $baseDosDocumentos += (float) str_replace(',', '.', $campos[$campoBase]);
            } elseif (!$saida && $campos[$cst] >= '50' && $campos[$cst] <= '66') {
                $creditoDosDocumentos += (float) str_replace(',', '.', $campos[$campoValor]);
            }
        }
        if (abs($base - $baseDosDocumentos) > 0.005) {
            $arquivo->pendencias[] = 'A base de ' . $imposto . ' da apuração (' . self::valor($base) . ') não é a dos documentos (' . self::valor($baseDosDocumentos) . '): confira nota sem protocolo, nota não travada ou mês só com nota de serviço.';
        }
        if (!$cumulativo && ($credito > 0 || $creditoDosDocumentos > 0)) {
            $arquivo->pendencias[] = 'Os documentos trazem crédito de ' . $imposto . ' de ' . self::valor($creditoDosDocumentos) . '; a apuração leva ' . self::valor($credito) . ' e não o desconta da contribuição.';
        }
    }
}
