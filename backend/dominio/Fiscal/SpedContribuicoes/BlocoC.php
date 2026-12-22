<?php

namespace Fx\Dominio\Fiscal\SpedContribuicoes;

use Fx\Dominio\Fiscal\SpedFiscal\Texto;

/** Bloco C: as notas de mercadoria emitidas e recebidas, a NFC-e e a conta de energia (bloco_C.php). */
final class BlocoC
{
    public static function linhas(Arquivo $arquivo): array
    {
        if (!self::temMovimento($arquivo)) {
            return array('|C001|1|', '|C990|2|');
        }
        $notas = self::lerNotas($arquivo);
        // No regime cumulativo a entrada não dá crédito e não sai (bloco_C.php:231).
        if ($arquivo->matriz['C004_Flag_Incidencia_Tributaria'] === '2') {
            $notas = array_values(array_filter($notas, static fn (array $nota): bool => $nota['saida'] === 'S'));
        }
        $emitidas = array_values(array_filter($notas, static fn (array $nota): bool => $nota['propria'] === '1'));
        $recebidas = array_values(array_filter($notas, static fn (array $nota): bool => $nota['propria'] !== '1'));
        $itens = array('1' => self::itens($arquivo, 'T008', $emitidas), '0' => self::itens($arquivo, 'T014', $recebidas));
        $importacoes = self::importacoes($arquivo, array_filter($emitidas, self::importada(...)));
        $linhas = array('|C001|0|', '|C010|' . $arquivo->cnpj . '|2|');
        foreach ($notas as $nota) {
            $arquivo->temDocumento = true;
            $arquivo->participantes[(string) $nota['participante']] = true;
            $linhas[] = self::c100($nota);
            if (self::importada($nota)) {
                $importacao = $nota['propria'] === '1' ? $importacoes[$nota['id']][0] ?? null : null;
                $linhas[] = Texto::registro(array('C120', '0', preg_replace('/[^0-9]/', '', (string) ($importacao['di'] ?? '')), self::valor($importacao['pis'] ?? 0), self::valor($importacao['cofins'] ?? 0), ''));
            }
            $daNota = $itens[$nota['propria']][$nota['id']] ?? array();
            foreach ($daNota as $item) {
                self::citar($arquivo, $nota, $item);
            }
            array_push($linhas, ...($nota['modelo'] === '65' ? self::c175($daNota) : self::c170($daNota)));
        }
        array_push($linhas, ...self::energia($arquivo));
        $linhas[] = '|C990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    private static function valor(mixed $numero): string
    {
        return Texto::decimal($numero, 2);
    }

    private static function importada(array $nota): bool
    {
        return $nota['saida'] !== 'S' && str_starts_with(Texto::codigo($nota['cfop']), '3');
    }

    /** Sem nota emitida nem recebida com imposto, o bloco não abre, mesmo com conta de energia (bloco_C.php:27-64). */
    private static function temMovimento(Arquivo $arquivo): bool
    {
        return $arquivo->ler(
            'SELECT 1 AS movimento_c FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id WHERE ' . Arquivo::emitida() . ' AND T007_Numero_Protocolo_Nfe > 0'
            . ' UNION SELECT 1 FROM T013 LEFT JOIN T013A ON T013A_T013_Id = T013_Id WHERE ' . $arquivo->recebida()
            . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo = '5') AND (T013_Valor_Total_PIS > 0 OR T013_Valor_Total_COFINS > 0)",
            array(...$arquivo->dias(), ...$arquivo->horas()),
        ) !== array();
    }

    /** Com PIS ou COFINS, ou de CFOP com alíquota zero, isenta ou suspensa (bloco_C.php:102-228). */
    private static function lerNotas(Arquivo $arquivo): array
    {
        return $arquivo->ler(
            "SELECT T007_Id AS id, '1' AS propria, T007_Flag_Entrada_Saida AS saida, IF(T007_Flag_ACP = '8', '65', '55') AS modelo, D006_Codigo_CFOP AS cfop, T007_D024_Id AS participante, T007_Numero_Nota_Fiscal AS numero,"
            . ' T007_Chave_Acesso_Nfe AS chave, T007_Data_Emissao AS emissao, T007_Data_Saida AS data, T007_Valor_Total AS total, T007_Valor_Desconto AS desconto, T007_Valor_Total_Produtos AS produtos, T007_Flag_Frete AS frete,'
            . " T007_Valor_Frete AS valor_frete, 'S' AS destaca_frete, T007_Valor_Despesas_Acessorias AS despesas, T007_Valor_Total_Base_ICMS AS base_icms, T007_Valor_Total_ICMS AS icms, T007_Valor_Base_ICMS_Substituicao AS base_st,"
            . ' T007_Valor_ICMS_Substituicao_Retencao AS st, T007_Valor_Total_IPI AS ipi, T007_Valor_Total_PIS AS pis, T007_Valor_Total_COFINS AS cofins'
            . ' FROM T007 LEFT JOIN T007A ON T007A_T007_Id = T007_Id LEFT JOIN D006 ON D006_Id = T007_D006_Id WHERE ' . Arquivo::emitida() . " AND T007_Numero_Protocolo_Nfe > 0 AND T007_Flag_ACP IN ('6', '8')"
            . ' AND (T007_Valor_Total_PIS > 0 OR T007_Valor_Total_COFINS > 0 OR D006_Situacao_Tributaria_PIS IN (6, 8, 9) OR D006_Situacao_Tributaria_COFINS IN (6, 8, 9))'
            . " UNION ALL SELECT T013_Id, '0', 'E', IF(T013_Tipo = '5', '01', '55'), D006_Codigo_CFOP, T013_D024_Id, T013_Numero_Nota_Fiscal, T013_Chave_Acesso_Nfe, T013_Data_Emissao, DATE(" . $arquivo->dataLancada . '), T013_Valor_Total,'
            . " T013_Valor_Desconto, T013_Valor_Total_Produtos, T013_Flag_Frete, T013_Valor_Frete, IFNULL(T013A_Flag_Destaca_Frete_SPED, 'S'), T013_Valor_Despesas_Acessorias, T013_Valor_Total_Base_ICMS, T013_Valor_Total_ICMS,"
            . ' T013_Valor_Total_Base_ICMS_Substituicao, T013_Valor_ICMS_Substituicao, T013_Valor_Total_IPI, T013_Valor_Total_PIS, T013_Valor_Total_COFINS'
            . ' FROM T013 LEFT JOIN T013A ON T013A_T013_Id = T013_Id LEFT JOIN D006 ON D006_Id = T013_D006_Id WHERE ' . $arquivo->recebida()
            . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo = '5')"
            . ' AND (T013_Valor_Total_PIS > 0 OR T013_Valor_Total_COFINS > 0 OR D006_Situacao_Tributaria_PIS IN (8, 9) OR D006_Situacao_Tributaria_COFINS IN (8, 9))'
            . ' ORDER BY emissao, propria DESC, id',
            array(...$arquivo->dias(), ...$arquivo->horas()),
        );
    }

    private static function c100(array $nota): string
    {
        $destaca = $nota['destaca_frete'] === 'S';
        return Texto::registro(array(
            'C100', $nota['saida'] === 'S' ? '1' : '0', $nota['propria'] === '1' ? '0' : '1', $nota['participante'], $nota['modelo'], '00', '', $nota['numero'], $nota['chave'],
            Texto::data(substr((string) $nota['emissao'], 0, 10)), Texto::data((string) $nota['data']), self::valor($nota['total']), '2', self::desconto($nota['desconto']), '', self::valor($nota['produtos']),
            $destaca ? $nota['frete'] : '9', $destaca ? self::valor($nota['valor_frete']) : '0,00', '', self::valor($nota['despesas']), self::valor($nota['base_icms']), self::valor($nota['icms']),
            self::valor($nota['base_st']), self::valor($nota['st']), self::valor($nota['ipi']), self::valor($nota['pis']), self::valor($nota['cofins']), '', '',
        ));
    }

    /** Vazio quando não há. No PHP 7, o Hardness também deixava vazio o desconto menor que um real. */
    private static function desconto(?string $desconto): string
    {
        return (float) $desconto > 0 ? self::valor($desconto) : '';
    }

    private static function c170(array $itens): array
    {
        $linhas = array();
        foreach ($itens as $posicao => $item) {
            $cfop = Texto::codigo($item['cfop']);
            [$pis, $cofins] = self::situacoes($item);
            $icms = substr((string) $item['cst_icms'], -3);
            $aliquotaCofins = $cofins === '01' && (float) $item['aliquota_cofins'] <= 0 ? '3' : $item['aliquota_cofins'];
            // CST 03, por quantidade: a quantidade sai no lugar da alíquota em reais, como no Hardness (bloco_C.php:508).
            $porQuantidade = $item['cst_pis'] === '03' && $item['cst_cofins'] === '03';
            $base = static fn (?string $base, ?string $aliquota): array => $porQuantidade
                ? array('', '', '0,00', number_format((float) $item['quantidade'], 5, '.', ''))
                : array(self::valor($base), self::valor($aliquota), '', '');
            $linhas[] = Texto::registro(array(
                // A movimentação física sai sempre 1: falta uma vírgula na consulta do Hardness (bloco_C.php:127).
                'C170', (string) ($posicao + 1), $item['produto'], $item['descricao'], self::valor($item['quantidade']), $item['unidade'], self::valor($item['valor']), self::desconto($item['desconto']), '1',
                strlen($icms) === 2 ? $item['origem'] . $icms : $icms, $cfop, $cfop, self::valor($item['base_icms']), self::valor($item['aliquota_icms']), self::valor($item['icms']),
                self::valor($item['base_st']), self::valor($item['aliquota_st']), self::valor($item['st']), '0', str_pad((string) $item['cst_ipi'], 2, '0', STR_PAD_LEFT), '',
                self::valor($item['base_ipi']), self::valor($item['aliquota_ipi']), self::valor($item['ipi']),
                $pis, ...$base($item['base_pis'], $item['aliquota_pis']), ...array(self::valor($item['pis'])),
                ...array($cofins), ...$base($item['base_cofins'], $aliquotaCofins), ...array(self::valor($item['cofins']), $item['conta']),
            ));
        }
        return $linhas;
    }

    /** A entrada de CFOP 1 e 2 sai sempre com o CST 99, e a de CFOP 3, quando algum dos dois é até 50 (bloco_C.php:498). */
    private static function situacoes(array $item): array
    {
        $digito = explode('.', (string) $item['cfop'])[0];
        return in_array($digito, array('1', '2'), true) || ($digito === '3' && min((int) $item['cst_pis'], (int) $item['cst_cofins']) <= 50)
            ? array('99', '99')
            : array($item['cst_pis'], $item['cst_cofins']);
    }

    /** A NFC-e por CST, CFOP e alíquota. A consulta do Hardness tem erro de sintaxe (bloco_C.php:622) e o registro nunca saiu. */
    private static function c175(array $itens): array
    {
        $grupos = array();
        foreach ($itens as $item) {
            $chave = array($item['cst_pis'], $item['cst_cofins'], $item['cfop'], (float) $item['aliquota_pis'], (float) $item['aliquota_cofins']);
            $grupo = &$grupos[implode('|', $chave)];
            $grupo ??= array('chave' => $chave, 'conta' => $item['conta'], 'preco' => 0.0, 'base_pis' => 0.0, 'pis' => 0.0, 'base_cofins' => 0.0, 'cofins' => 0.0);
            foreach (array('preco', 'base_pis', 'pis', 'base_cofins', 'cofins') as $soma) {
                $grupo[$soma] += (float) $item[$soma];
            }
            unset($grupo);
        }
        usort($grupos, static fn (array $a, array $b): int => $a['chave'] <=> $b['chave']);
        return array_map(static fn (array $grupo): string => Texto::registro(array(
            'C175', Texto::codigo($grupo['chave'][2]), self::valor($grupo['preco']), '0,00', $grupo['chave'][0], self::valor($grupo['base_pis']), self::valor($grupo['chave'][3]), '', '', self::valor($grupo['pis']),
            $grupo['chave'][1], self::valor($grupo['base_cofins']), self::valor($grupo['chave'][4]), '', '', self::valor($grupo['cofins']), $grupo['conta'], '',
        )), $grupos);
    }

    private static function citar(Arquivo $arquivo, array $nota, array $item): void
    {
        foreach (array('naturezas' => 'natureza_id', 'centros' => 'centro_id') as $cadastro => $campo) {
            if ((int) $item[$campo] > 0) {
                $arquivo->{$cadastro}[$item[$campo]] = true;
            }
        }
        if ((int) $item['conta_id'] > 0) {
            $arquivo->contas[$item['conta_id']] = (string) $item['conta'];
        }
        if ((string) $item['cfop'] === '') {
            $arquivo->pendencias[] = 'A nota ' . $nota['numero'] . ' tem item sem CFOP.';
        }
        // A NFC-e não cita produto nem unidade.
        if ($nota['modelo'] === '65') {
            return;
        }
        if ((int) $item['unidade_id'] > 0) {
            $arquivo->unidades[$item['unidade_id']] = true;
        }
        if ((int) $item['produto_id'] > 0) {
            $arquivo->produtos[$item['produto_id']] = true;
        } else {
            $arquivo->pendencias[] = 'A nota ' . $nota['numero'] . ' tem item sem produto.';
        }
    }

    /** Os itens por nota, com a conta do item, que vale mais que a da natureza de operação. */
    private static function itens(Arquivo $arquivo, string $tabela, array $notas): array
    {
        $propria = $tabela === 'T008';
        $nota = $propria ? 'T008_T007_Id' : 'T014_T013_Id';
        $colunas = $propria
            ? "T008_Valor_Total_Preco_Sem_Desconto AS valor, T008_Valor_Total_Preco AS preco, '' AS origem, T008_Aliquota_ICMS_ST AS aliquota_st, T008_Valor_ICMS_Substituicao_Retencao AS st"
            : 'T014_Valor_Total_Custo AS valor, T014_Valor_Total_Custo AS preco, T014_Flag_Origem_Produto AS origem, 0 AS aliquota_st, T014_Valor_ICMS_Substituicao AS st';
        return $arquivo->porNota(
            "SELECT $nota AS nota, D001_Id AS produto_id, D001_Codigo_Produto AS produto, D001_Descricao_Produto AS descricao, D037_Id AS unidade_id, D037_Unidade AS unidade, {$tabela}_Quantidade AS quantidade, $colunas,"
            . " {$tabela}_Valor_Total_Desconto AS desconto, {$tabela}_Flag_Situacao_Tributaria AS cst_icms, D006_Id AS natureza_id, D006_Codigo_CFOP AS cfop, {$tabela}_Valor_Base_ICMS AS base_icms, {$tabela}_Aliquota_ICMS AS aliquota_icms,"
            . " {$tabela}_Valor_ICMS AS icms, {$tabela}_Valor_Base_ICMS_Substituicao AS base_st, {$tabela}_Situacao_Tributaria_IPI AS cst_ipi, {$tabela}_Valor_Base_IPI AS base_ipi, {$tabela}_Aliquota_IPI AS aliquota_ipi, {$tabela}_Valor_IPI AS ipi,"
            . " {$tabela}_Situacao_Tributaria_PIS AS cst_pis, {$tabela}_Valor_Base_PIS AS base_pis, {$tabela}_Aliquota_PIS AS aliquota_pis, {$tabela}_Valor_PIS AS pis, {$tabela}_Situacao_Tributaria_COFINS AS cst_cofins,"
            . " {$tabela}_Valor_Base_COFINS AS base_cofins, {$tabela}_Aliquota_COFINS AS aliquota_cofins, {$tabela}_Valor_COFINS AS cofins, D014_Id AS conta_id, D014_Codigo_Plano_Conta_Fiscal AS conta, D073_Id AS centro_id"
            . " FROM $tabela LEFT JOIN {$tabela}A ON {$tabela}A_{$tabela}_Id = {$tabela}_Id LEFT JOIN D009 ON D009_Id = {$tabela}_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id"
            . " LEFT JOIN D037 ON D037_Id = {$tabela}_D037_Id LEFT JOIN D006 ON D006_Id = {$tabela}_D006_Id LEFT JOIN D014 ON D014_Id = IF({$tabela}A_D014_Id > 0, {$tabela}A_D014_Id, D006_D014_Id)"
            . " LEFT JOIN D073 ON D073_Id = D014_D073_Id WHERE $nota IN (%s) ORDER BY {$tabela}_Id",
            array_column($notas, 'id'),
        );
    }

    /** O número da D.I. e os impostos da nota de importação que a empresa emitiu. A recebida sai sem eles, como no Hardness. */
    private static function importacoes(Arquivo $arquivo, array $notas): array
    {
        return $arquivo->porNota(
            'SELECT T007_Id AS nota, T075_Numero_DI AS di, SUM(T008_Valor_PIS) AS pis, SUM(T008_Valor_COFINS) AS cofins FROM T007 LEFT JOIN T075 ON T075_Id = T007_T075_Id LEFT JOIN T008 ON T008_T007_Id = T007_Id WHERE T007_Id IN (%s) GROUP BY T007_Id',
            array_column($notas, 'id'),
        );
    }

    /** C500, C501 e C505: a conta de energia, modelo 06 ou NF3e, com a base do crédito (bloco_C.php:894-1024). */
    private static function energia(Arquivo $arquivo): array
    {
        $contas = $arquivo->ler(
            "SELECT T013_Id AS id, T013_D024_Id AS participante, IF(T013_Tipo = '6', '06', '66') AS modelo, T013_Serie AS serie, T013_Numero_Nota_Fiscal AS numero, T013_Data_Emissao AS emissao, DATE(" . $arquivo->dataLancada . ') AS data,'
            . ' T013_Valor_Total AS total, T013_Valor_Total_ICMS AS icms, T013_Valor_Total_PIS AS pis, T013_Valor_Total_COFINS AS cofins, T013_Chave_Acesso_Nfe AS chave'
            . ' FROM T013 LEFT JOIN T013A ON T013A_T013_Id = T013_Id WHERE ' . $arquivo->recebida() . " AND T013_Tipo IN ('6', '11') AND (T013_Valor_Total_PIS > 0 OR T013_Valor_Total_COFINS > 0) ORDER BY T013_Id",
            $arquivo->horas(),
        );
        $itens = $arquivo->porNota(
            'SELECT T014_T013_Id AS nota, D006_Flag_Deb_Crd_PIS AS credita_pis, D006_Flag_Deb_Crd_COFINS AS credita_cofins, T014_Valor_Total_Custo AS valor, D006_Base_Calculo_Credito AS credito,'
            . ' T014_Situacao_Tributaria_PIS AS cst_pis, T014_Valor_Base_PIS AS base_pis, T014_Aliquota_PIS AS aliquota_pis, T014_Valor_PIS AS pis,'
            . ' T014_Situacao_Tributaria_COFINS AS cst_cofins, T014_Valor_Base_COFINS AS base_cofins, T014_Aliquota_COFINS AS aliquota_cofins, T014_Valor_COFINS AS cofins, D014_Id AS conta_id, D014_Codigo_Plano_Conta_Fiscal AS conta'
            . ' FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id LEFT JOIN D014 ON D014_Id = D006_D014_Id WHERE T014_T013_Id IN (%s) ORDER BY T014_Id',
            array_column($contas, 'id'),
        );
        $linhas = array();
        foreach ($contas as $conta) {
            $arquivo->temDocumento = true;
            $arquivo->participantes[(string) $conta['participante']] = true;
            $linhas[] = Texto::registro(array(
                'C500', $conta['participante'], $conta['modelo'], '00', $conta['serie'], '', $conta['numero'], Texto::data(substr((string) $conta['emissao'], 0, 10)), Texto::data((string) $conta['data']),
                self::valor($conta['total']), self::valor($conta['icms']), '', self::valor($conta['pis']), self::valor($conta['cofins']), $conta['chave'],
            ));
            foreach (array('C501' => 'pis', 'C505' => 'cofins') as $registro => $imposto) {
                foreach ($itens[$conta['id']] ?? array() as $item) {
                    if ($item['credita_' . $imposto] !== 'S') {
                        continue;
                    }
                    $linhas[] = Texto::registro(array(
                        $registro, $item['cst_' . $imposto], self::valor($item['valor']), $item['credito'], self::valor($item['base_' . $imposto]), self::valor($item['aliquota_' . $imposto]), self::valor($item[$imposto]), $item['conta'],
                    ));
                    // O Hardness cita a conta sem a pôr no 0500.
                    if ((int) $item['conta_id'] > 0) {
                        $arquivo->contas[$item['conta_id']] = (string) $item['conta'];
                    }
                }
            }
        }
        return $linhas;
    }
}
