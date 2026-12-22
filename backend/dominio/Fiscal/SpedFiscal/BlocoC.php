<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/**
 * Bloco C: as notas de mercadoria emitidas e recebidas e as contas de energia (bloco_C.php). O Hardness lê a
 * base nota a nota; aqui cada consulta traz um lote de notas. Onde ele não ordena, a ordem é a do código.
 *
 * O cupom de ECF (C400 a C470, bloco_C.php:1220-1365) não foi portado: nenhuma tela cadastra a ECF.
 */
final class BlocoC
{
    /** O CST de IPI da nota de terceiro vira o de entrada (bloco_C.php:660-683). */
    private const IPI_DE_ENTRADA = array('50' => '00', '51' => '01', '52' => '02', '53' => '03', '54' => '04', '55' => '05', '99' => '49');
    private const LOTE = 500;

    public static function linhas(Arquivo $arquivo): array
    {
        $linhas = self::temMovimento($arquivo) ? array('|C001|0|', ...self::notas($arquivo), ...self::energia($arquivo)) : array('|C001|1|');
        $linhas[] = '|C990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    /** bloco_C.php:26-47: conta a emitida ou recebida com protocolo, e não a cancelada. */
    private static function temMovimento(Arquivo $arquivo): bool
    {
        $data = $arquivo->dataDaNotaRecebida;
        return (bool) ($arquivo->ler(
            "SELECT EXISTS (SELECT 1 FROM T007 WHERE T007_Data_Emissao >= ? AND T007_Data_Emissao <= ? AND T007_C004_Id = ? AND T007_Flag_Cancelada != 'S' AND T007_Numero_Protocolo_Nfe > 0)"
            . " OR EXISTS (SELECT 1 FROM T013 WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Numero_Protocolo_Nfe > 0 AND T013_Flag_Estoque_Finalizado = 'S') AS tem_movimento",
            array(...$arquivo->dias(), ...$arquivo->horas()),
        )[0]['tem_movimento'] ?? false);
    }

    private static function notas(Arquivo $arquivo): array
    {
        $notas = self::lerNotas($arquivo);
        $emitidas = $recebidas = array();
        foreach ($notas as $nota) {
            if ($nota['recebida'] === '1') {
                $recebidas[] = $nota['id'];
            } elseif ($nota['cancelada'] !== 'S') {
                $emitidas[] = $nota['id'];
            }
        }
        $itens = array('0' => self::itensEmitidos($arquivo, $emitidas), '1' => self::itensRecebidos($arquivo, $recebidas));
        $observacoes = array('0' => self::observacoes($arquivo, 'T297_T007_Id', $emitidas), '1' => self::observacoes($arquivo, 'T297_T013_Id', $recebidas));
        $citadas = self::citadas($arquivo, $emitidas);
        $importacoes = self::importacoes($arquivo, array_column(array_filter($notas, static fn (array $nota): bool => $nota['recebida'] === '0' && str_starts_with(Texto::codigo($nota['cfop']), '3')), 'id'));

        $linhas = array();
        foreach ($notas as $nota) {
            $linhas[] = self::c100($arquivo, $nota);
            if ($nota['cancelada'] === 'S') {
                continue;
            }
            $saida = $nota['operacao'] === 'S';
            $partilha = (float) $nota['icms_partilha'];
            if ($nota['modelo'] === '55' && ((float) $nota['fcp_partilha'] > 0 || $partilha > 0)) {
                // Na saída o ICMS é do destino; na entrada, da origem.
                $linhas[] = Texto::registro(array('C101', $arquivo->valor($nota['fcp_partilha']), $arquivo->valor($saida ? $partilha : 0), $arquivo->valor($saida ? 0 : $partilha)));
            }
            $emitida = $nota['recebida'] === '0';
            if ($emitida && $nota['modelo'] === '55' && isset($citadas[$nota['id']])) {
                $linhas[] = '|C110|1.1||';
                $arquivo->informacoes['1.1'] = 'Documento(s) referenciado(s):';
                foreach ($citadas[$nota['id']] as $citada) {
                    // O laço do Hardness reusa $IND_OPER (bloco_C.php:449): daqui em diante vale a operação da
                    // última nota citada, e é ela que decide o C120 e se o C190 zera o imposto sem crédito.
                    $saida = $citada['operacao'] === 'S';
                    $linhas[] = Texto::registro(array('C113', $saida ? '1' : '0', $citada['recebida'], $citada['participante'], $citada['modelo'], $citada['serie'], '', $citada['numero'], Texto::data(substr((string) $citada['emissao'], 0, 10)), $citada['chave']));
                }
            }
            if (!$saida && str_starts_with(Texto::codigo($nota['cfop']), '3')) {
                $di = $emitida ? $importacoes[$nota['id']][0] ?? array() : array();
                $linhas[] = Texto::registro(array('C120', '0', Texto::codigo($di['di'] ?? ''), $arquivo->valor($di['pis'] ?? 0), $arquivo->valor($di['cofins'] ?? 0), ''));
            }
            $daNota = $itens[$nota['recebida']][$nota['id']] ?? array();
            if (!$emitida) {
                foreach ($daNota as $posicao => $item) {
                    $linhas[] = self::c170($arquivo, $nota, $item, $posicao + 1);
                }
            }
            array_push($linhas, ...self::c190($arquivo, $daNota, $saida));
            foreach ($observacoes[$nota['recebida']][$nota['id']] ?? array() as $observacao) {
                $arquivo->observacoes[(string) $observacao['codigo']] ??= (string) $observacao['descricao'];
                $linhas[] = Texto::registro(array('C195', $observacao['codigo'], Texto::espacos($observacao['complemento'])));
                foreach ($observacao['ajustes'] as $ajuste) {
                    $linhas[] = Texto::registro(array(
                        'C197', $ajuste['codigo'], Texto::espacos($ajuste['complemento']), $ajuste['produto'],
                        $arquivo->valor($ajuste['base']), $arquivo->valor($ajuste['aliquota']), $arquivo->valor($ajuste['icms']), $arquivo->valor($ajuste['outros']),
                    ));
                }
            }
        }
        if ($arquivo->ler('SELECT D141_Id AS ecf FROM D141 LIMIT 1', array()) !== array()) {
            $arquivo->pendencias[] = 'Há ECF cadastrada, e os registros de cupom fiscal (C400 a C470) não são gerados.';
        }
        return $linhas;
    }

    /** bloco_C.php:67-219. */
    private static function lerNotas(Arquivo $arquivo): array
    {
        $data = $arquivo->dataDaNotaRecebida;
        // O imposto da recebida soma só o item com crédito.
        $credito = static fn (string $coluna, string $flag): string => "(SELECT SUM($coluna) FROM T014 INNER JOIN D006 AS cfop_do_item ON cfop_do_item.D006_Id = T014_D006_Id WHERE T014_T013_Id = T013_Id AND cfop_do_item.$flag = 'S')";
        return $arquivo->ler(
            'SELECT * FROM (SELECT 0 AS recebida, T007_Id AS id, T007_D024_Id AS participante, D006_Codigo_CFOP AS cfop, T007_Flag_Entrada_Saida AS operacao,'
            . " IF(T007_Flag_ACP = '6', '55', '65') AS modelo, T007_Serie AS serie, T007_Numero_Nota_Fiscal AS numero, T007_Chave_Acesso_Nfe AS chave, T007_Data_Emissao AS emissao, T007_Data_Saida AS saida,"
            . ' T007_Valor_Total AS total, T007_Valor_Desconto AS desconto, T007_Valor_Total_Produtos AS produtos, T007_Flag_Frete AS tipo_frete, T007_Valor_Frete AS frete, \'S\' AS destaca_frete,'
            . ' T007_Valor_Despesas_Acessorias AS despesas, T007_Valor_Total_Base_ICMS_Impresso AS base_icms, T007_Valor_Total_ICMS AS icms, T007_Valor_Base_ICMS_Substituicao AS base_st,'
            . ' T007_Valor_ICMS_Substituicao_Retencao AS st, T007_Valor_Total_IPI AS ipi, T007_Valor_Total_IPI_Devolucao AS ipi_devolucao, T007_Valor_Total_PIS AS pis, T007_Valor_Total_COFINS AS cofins,'
            . " T007_Flag_Finalidade_NFe AS finalidade, T007_Flag_Cancelada AS cancelada, T007_Valor_Total_FCP_Partilha AS fcp_partilha, T007_Valor_Total_Partilha_ICMS_Destino AS icms_partilha, '' AS situacao"
            . ' FROM T007 LEFT JOIN D006 ON D006_Id = T007_D006_Id'
            . " WHERE T007_Data_Emissao >= ? AND T007_Data_Emissao <= ? AND T007_C004_Id = ? AND T007_Numero_Protocolo_Nfe > 0 AND T007_Flag_ACP IN ('6', '8')"
            . " AND NOT (T007_Flag_Cancelada = 'S' AND T007_Flag_ACP = '8')"
            . " UNION ALL SELECT 1, T013_Id, T013_D024_Id, D006_Codigo_CFOP, 'E', IF(T013_Tipo = '5', '01', '55'), T013_Serie, T013_Numero_Nota_Fiscal, T013_Chave_Acesso_Nfe, T013_Data_Emissao, DATE({$arquivo->dataLancada}),"
            . " T013_Valor_Total, T013_Valor_Desconto, T013_Valor_Total_Produtos, T013_Flag_Frete, T013_Valor_Frete, IFNULL(MAX(T013A_Flag_Destaca_Frete_SPED), 'S'), T013_Valor_Despesas_Acessorias,"
            . ' ' . $credito('T014_Valor_Base_ICMS', 'D006_Flag_Deb_Crd_ICMS') . ', ' . $credito('T014_Valor_ICMS', 'D006_Flag_Deb_Crd_ICMS') . ', T013_Valor_Total_Base_ICMS_Substituicao, T013_Valor_ICMS_Substituicao,'
            . ' ' . $credito('T014_Valor_IPI', 'D006_Flag_Credita_IPI') . ', 0, ' . $credito('T014_Valor_PIS', 'D006_Flag_Deb_Crd_PIS') . ', ' . $credito('T014_Valor_COFINS', 'D006_Flag_Deb_Crd_COFINS') . ','
            . " T013_Flag_Finalidade_NFe, '', 0, 0, MAX(T013A_Codigo_Situacao_Documento)"
            . ' FROM T013 LEFT JOIN D006 ON D006_Id = T013_D006_Id LEFT JOIN T013A ON T013A_T013_Id = T013_Id'
            . " WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Flag_Estoque_Finalizado = 'S'"
            . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo = '5') GROUP BY T013_Id) AS notas ORDER BY emissao, recebida, id",
            array(...$arquivo->dias(), ...$arquivo->horas()),
        );
    }

    private static function c100(Arquivo $arquivo, array $nota): string
    {
        $inicio = array('C100', $nota['operacao'] === 'S' ? '1' : '0', $nota['recebida']);
        if ($nota['cancelada'] === 'S') {
            return Texto::registro(array(...$inicio, '', $nota['modelo'], '02', $nota['serie'], $nota['numero'], $nota['chave'], ...array_fill(0, 20, '')));
        }
        $valor = $arquivo->valor(...);
        $nfce = $nota['modelo'] === '65';
        $destaca = $nota['destaca_frete'] === 'S';
        return Texto::registro(array(
            ...$inicio,
            $nfce ? '' : $nota['participante'],
            $nota['modelo'],
            $nota['situacao'] ?: '00',
            $nota['serie'],
            $nota['numero'],
            $nota['chave'],
            Texto::data(substr((string) $nota['emissao'], 0, 10)),
            Texto::data((string) $nota['saida']),
            $valor($nota['total']),
            '2',
            $valor($nota['desconto']),
            '',
            $valor($nota['produtos']),
            $destaca ? $nota['tipo_frete'] : '9',
            $destaca ? $valor($nota['frete']) : '0,00',
            '',
            $valor($nota['despesas']),
            $valor($nota['base_icms']),
            $valor($nota['icms']),
            // A NFC-e não leva ST, IPI, PIS nem COFINS.
            ...($nfce ? array('', '', '', '', '') : array(
                $valor($nota['base_st']), $valor($nota['st']), $valor((float) $nota['ipi'] + (float) $nota['ipi_devolucao']), $valor($nota['pis']), $valor($nota['cofins']),
            )),
            '',
            '',
        ));
    }

    /** O item da nota de terceiro (bloco_C.php:640-826). */
    private static function c170(Arquivo $arquivo, array $nota, array $item, int $posicao): string
    {
        $arquivo->produtos[(string) $item['produto']] = (string) $item['codigo'];
        $arquivo->unidades[(string) $item['unidade_id']] = true;
        $valor = $arquivo->valor(...);
        $imposto = static fn (string $nome): array => $item['credita_' . $nome] === 'S'
            ? array($valor($item['base_' . $nome]), $valor($item['aliquota_' . $nome]), $valor($item[$nome]))
            : array('0,00', '0,00', '0,00');
        $pis = $imposto('pis');
        $cofins = $imposto('cofins');
        // CST 03 nos dois: por quantidade, sem base nem alíquota em percentual. O Hardness escreve a quantidade crua, com cinco casas e ponto.
        $porQuantidade = $item['cst_pis'] === '03' && $item['cst_cofins'] === '03';
        $quantidade = $porQuantidade ? array('0', $item['quantidade']) : array('', '');
        if ($porQuantidade && $item['credita_pis'] === 'S') {
            $pis = array('', '', $pis[2]);
        }
        if ($porQuantidade && $item['credita_cofins'] === 'S') {
            $cofins = array('', '', $cofins[2]);
        }
        return Texto::registro(array(
            'C170', (string) $posicao, $item['codigo'], Texto::limpo($item['descricao']), $valor($item['quantidade']), Texto::limpo($item['unidade']), $valor($item['custo']),
            (float) $item['desconto'] > 0 ? $valor($item['desconto']) : '',
            $nota['finalidade'] === '1' ? '0' : '1',
            self::cst($item), Texto::codigo($item['cfop']), '',
            ...$imposto('icms'),
            ...array($valor($item['base_st']), $valor(0), $valor($item['st']), '0'),
            ...array(self::IPI_DE_ENTRADA[$item['cst_ipi']] ?? $item['cst_ipi'], ''),
            ...$imposto('ipi'),
            ...array($item['cst_pis'], $pis[0], $pis[1], ...$quantidade, ...array($pis[2])),
            ...array($item['cst_cofins'], $cofins[0], $cofins[1], ...$quantidade, ...array($cofins[2])),
            ...array('', ''),
        ));
    }

    /** O total por CST, CFOP e alíquota (bloco_C.php:985-1155). */
    private static function c190(Arquivo $arquivo, array $itens, bool $saida): array
    {
        $grupos = array();
        foreach ($itens as $item) {
            $comIcms = $saida || $item['credita_icms'] === 'S';
            $cst = self::cst($item);
            $cfop = Texto::codigo($item['cfop']);
            $aliquota = $arquivo->valor($comIcms ? $item['aliquota_icms'] : 0);
            $valores = array(
                (float) $item['operacao'] - (float) $item['desconto'],
                $comIcms ? (float) $item['base_icms'] : 0.0,
                $comIcms ? (float) $item['icms'] : 0.0,
                (float) $item['base_st'],
                (float) $item['st'],
                max(0.0, (float) $item['reducao']),
                $saida || $item['credita_ipi'] === 'S' ? (float) $item['ipi'] + (float) $item['ipi_devolucao'] : 0.0,
            );
            $chave = $cst . '-' . $cfop . '-' . $aliquota;
            $grupos[$chave] ??= array(array('C190', $cst, $cfop, $aliquota), array_fill(0, 7, 0.0));
            foreach ($valores as $i => $parcela) {
                $grupos[$chave][1][$i] += $parcela;
            }
        }
        return array_values(array_map(static fn (array $grupo): string => Texto::registro(array(...$grupo[0], ...array_map($arquivo->valor(...), $grupo[1]), ...array(''))), $grupos));
    }

    /** O CST de duas posições ganha a origem do produto; o CSOSN já vem com três. */
    private static function cst(array $item): string
    {
        $cst = substr((string) $item['cst'], -3);
        return strlen($cst) === 2 ? $item['origem'] . $cst : $cst;
    }

    private static function itensRecebidos(Arquivo $arquivo, array $notas): array
    {
        $frete = "IF(IFNULL(T013A_Flag_Destaca_Frete_SPED, 'S') = 'S' AND T013_Numero_Conhecimento = 'NAO TEM', T014_Valor_Frete, 0)";
        return self::porNota(
            $arquivo,
            'SELECT T014_T013_Id AS nota, D001_Id AS produto, D001_Codigo_Produto AS codigo, D001_Descricao_Produto AS descricao, D037_Id AS unidade_id, D037_Unidade AS unidade, CAST(T014_Quantidade AS DECIMAL(20,5)) AS quantidade,'
            . ' T014_Valor_Total_Custo AS custo, T014_Valor_Total_Desconto AS desconto, T014_Flag_Situacao_Tributaria AS cst, T014_Flag_Origem_Produto AS origem, D006_Codigo_CFOP AS cfop,'
            . ' T014_Valor_Base_ICMS AS base_icms, T014_Aliquota_ICMS AS aliquota_icms, T014_Valor_ICMS AS icms, T014_Valor_Base_ICMS * (T014_Percentual_Reducao_ICMS / 100) AS reducao,'
            . ' T014_Valor_Base_ICMS_Substituicao AS base_st, T014_Valor_ICMS_Substituicao AS st, T014_Situacao_Tributaria_IPI AS cst_ipi, T014_Valor_Base_IPI AS base_ipi, T014_Aliquota_IPI AS aliquota_ipi,'
            . ' T014_Valor_IPI AS ipi, 0 AS ipi_devolucao, T014_Situacao_Tributaria_PIS AS cst_pis, T014_Valor_Base_PIS AS base_pis, T014_Aliquota_PIS AS aliquota_pis, T014_Valor_PIS AS pis,'
            . ' T014_Situacao_Tributaria_COFINS AS cst_cofins, T014_Valor_Base_COFINS AS base_cofins, T014_Aliquota_COFINS AS aliquota_cofins, T014_Valor_COFINS AS cofins,'
            . " T014_Valor_Total_Custo + IFNULL(T014_Valor_IPI, 0) + T014_Valor_ICMS_Substituicao + $frete + T014_Valor_Despesas_Acessorias + T014_Valor_FCP_ST AS operacao,"
            . ' D006_Flag_Deb_Crd_ICMS AS credita_icms, D006_Flag_Credita_IPI AS credita_ipi, D006_Flag_Deb_Crd_PIS AS credita_pis, D006_Flag_Deb_Crd_COFINS AS credita_cofins'
            . ' FROM T014 INNER JOIN T013 ON T013_Id = T014_T013_Id LEFT JOIN T013A ON T013A_T013_Id = T013_Id LEFT JOIN D009 ON D009_Id = T014_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D006 ON D006_Id = T014_D006_Id'
            . ' WHERE T014_T013_Id IN (%s) ORDER BY T014_Id',
            $notas,
        );
    }

    private static function itensEmitidos(Arquivo $arquivo, array $notas): array
    {
        return self::porNota(
            $arquivo,
            "SELECT T008_T007_Id AS nota, T008_Flag_Situacao_Tributaria AS cst, '' AS origem, D006_Codigo_CFOP AS cfop, T008_Aliquota_ICMS AS aliquota_icms, ROUND(T008_Valor_Base_ICMS_Impresso, 2) AS base_icms,"
            . ' T008_Valor_ICMS AS icms, T008_Valor_Base_ICMS_Impresso * (T008_Percentual_Reducao_ICMS / 100) AS reducao, T008_Valor_Base_ICMS_Substituicao AS base_st, T008_Valor_ICMS_Substituicao_Retencao AS st,'
            . ' T008_Valor_IPI AS ipi, T008_Valor_IPI_Devolucao AS ipi_devolucao, T008_Valor_Total_Desconto AS desconto,'
            . ' ROUND(T008_Valor_Total_Preco + IFNULL(T008_Valor_IPI, 0) + T008_Valor_ICMS_Substituicao_Retencao + T008_Valor_Total_Frete + T008_Valor_Total_Despesas_Acessorias + T008_Valor_IPI_Devolucao + T008_Valor_FCP_ST, 2) AS operacao,'
            . ' D006_Flag_Deb_Crd_ICMS AS credita_icms, D006_Flag_Credita_IPI AS credita_ipi'
            . ' FROM T008 LEFT JOIN D006 ON D006_Id = T008_D006_Id WHERE T008_T007_Id IN (%s) ORDER BY T008_Id',
            $notas,
        );
    }

    /** As notas citadas nas emitidas, próprias e de fornecedores (bloco_C.php:395-446). */
    private static function citadas(Arquivo $arquivo, array $notas): array
    {
        return self::porNota(
            $arquivo,
            'SELECT DISTINCT citadas.* FROM (SELECT T132_T007_Id AS nota, 0 AS recebida, T007_Id AS id, T007_Flag_Entrada_Saida AS operacao, T007_D024_Id AS participante,'
            . " CASE T007_Flag_ACP WHEN '6' THEN '55' WHEN '8' THEN '65' ELSE '' END AS modelo, T007_Serie AS serie, T007_Numero_Nota_Fiscal AS numero, T007_Data_Emissao AS emissao, T007_Chave_Acesso_Nfe AS chave"
            . " FROM T132 INNER JOIN T007 ON T007_Chave_Acesso_Nfe = T132_Chave_Acesso WHERE T132_Tipo = 'NFe'"
            . " UNION ALL SELECT T132_T007_Id, 1, T013_Id, 'E', T013_D024_Id, CASE T013_Tipo WHEN '5' THEN '01' WHEN '1' THEN '55' ELSE '' END, T013_Serie, T013_Numero_Nota_Fiscal, T013_Data_Emissao, T013_Chave_Acesso_Nfe"
            . " FROM T132 INNER JOIN T013 ON T013_Chave_Acesso_Nfe = T132_Chave_Acesso WHERE T132_Tipo = 'NFe') AS citadas WHERE nota IN (%s) ORDER BY recebida, id",
            $notas,
        );
    }

    private static function importacoes(Arquivo $arquivo, array $notas): array
    {
        return self::porNota(
            $arquivo,
            'SELECT T008_T007_Id AS nota, SUM(T008_Valor_PIS) AS pis, SUM(T008_Valor_COFINS) AS cofins, MAX(T075_Numero_DI) AS di'
            . ' FROM T008 INNER JOIN T007 ON T007_Id = T008_T007_Id LEFT JOIN T075 ON T075_Id = T007_T075_Id WHERE T008_T007_Id IN (%s) GROUP BY T008_T007_Id',
            $notas,
        );
    }

    /** As observações da nota, cada uma com os ajustes do documento (bloco_C.php:1157-1211). */
    private static function observacoes(Arquivo $arquivo, string $coluna, array $notas): array
    {
        $porNota = self::porNota(
            $arquivo,
            "SELECT $coluna AS nota, T297_Id AS id, D188_Codigo_Observacao AS codigo, D188_Descricao_Observacao AS descricao, T297_Descricao_Complementar_Observacao AS complemento"
            . " FROM T297 LEFT JOIN D188 ON D188_Id = T297_D188_Id WHERE $coluna IN (%s) ORDER BY T297_Id",
            $notas,
        );
        $ajustes = self::porNota(
            $arquivo,
            'SELECT T298_T297_Id AS observacao, D189_Codigo_Ajuste AS codigo, T298_Descricao_Complementar_Ajuste AS complemento, D001_Codigo_Produto AS produto, T298_Valor_Base_ICMS AS base, T298_Aliquota_ICMS AS aliquota,'
            . ' T298_Valor_ICMS AS icms, T298_Outros_Valores AS outros FROM T298 LEFT JOIN D189 ON D189_Id = T298_D189_Id LEFT JOIN T014 ON T014_Id = T298_T014_Id LEFT JOIN T008 ON T008_Id = T298_T008_Id'
            . ' LEFT JOIN D009 ON D009_Id = COALESCE(T008_D009_Id, T014_D009_Id) LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE T298_T297_Id IN (%s) ORDER BY T298_Id',
            $porNota === array() ? array() : array_column(array_merge(...array_values($porNota)), 'id'),
            'observacao',
        );
        foreach ($porNota as &$observacoes) {
            foreach ($observacoes as &$observacao) {
                // UF e seis algarismos é ajuste da apuração: vai no bloco E, não no C197.
                $observacao['ajustes'] = array_filter($ajustes[$observacao['id']] ?? array(), static fn (array $ajuste): bool => !preg_match('/^[A-Z]{2}[0-9]{6}$/', trim((string) $ajuste['codigo'])));
            }
            unset($observacao);
        }
        return $porNota;
    }

    /** As contas de energia, modelos 06 e 66 (bloco_C.php:1370-1572). */
    private static function energia(Arquivo $arquivo): array
    {
        $data = $arquivo->dataDaNotaRecebida;
        $contas = $arquivo->ler(
            "SELECT T013_Id AS id, T013_Tipo AS tipo, T013_D024_Id AS participante, T013_Numero_Nota_Fiscal AS numero, T013_Serie AS serie, T013_Chave_Acesso_Nfe AS chave, T013_Flag_Finalidade_NFe AS finalidade, T013_Data_Emissao AS emissao, DATE({$arquivo->dataLancada}) AS entrada,"
            . ' T013_Valor_Desconto AS desconto, T013_Valor_Total_Produtos AS produtos, T013_Valor_Despesas_Acessorias AS despesas, T013_Valor_Mao_Obra AS mao_de_obra, T013_Valor_Total_Base_ICMS AS base_icms, T013_Valor_Total_ICMS AS icms,'
            . ' T013_Valor_Total_Base_ICMS_Substituicao AS base_st, T013_Valor_ICMS_Substituicao AS st, T013_Valor_Total_PIS AS pis, T013_Valor_Total_COFINS AS cofins, D014_Codigo_Plano_Conta_Fiscal AS conta,'
            . ' D006_Flag_Deb_Crd_ICMS AS credita_icms, D006_Flag_Deb_Crd_PIS AS credita_pis, D006_Flag_Deb_Crd_COFINS AS credita_cofins, T013_Tipo_Ligacao AS ligacao, T013_Grupo_Tensao AS tensao, T013_Classe_Consumo AS classe,'
            . ' MAX(T013A_Codigo_Situacao_Documento) AS situacao'
            . ' FROM T013 LEFT JOIN D006 ON D006_Id = T013_D006_Id LEFT JOIN D014 ON D014_Id = D006_D014_Id LEFT JOIN T013A ON T013A_T013_Id = T013_Id'
            . " WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Flag_Estoque_Finalizado = 'S' AND T013_Tipo IN ('6', '11') GROUP BY T013_Id ORDER BY T013_Id",
            $arquivo->horas(),
        );
        $ids = array_column($contas, 'id');
        $observacoes = self::porNota(
            $arquivo,
            'SELECT T297_T013_Id AS nota, D188_Codigo_Observacao AS codigo, D188_Descricao_Observacao AS descricao FROM T297 LEFT JOIN D188 ON D188_Id = T297_D188_Id WHERE T297_T013_Id IN (%s) ORDER BY T297_Id',
            $ids,
        );
        $totais = self::porNota(
            $arquivo,
            'SELECT T014_T013_Id AS nota, T014_Flag_Situacao_Tributaria AS cst, D006_Codigo_CFOP AS cfop, T014_Aliquota_ICMS AS aliquota, SUM(T014_Valor_Total_Custo) + SUM(T014_Valor_Despesas_Acessorias) AS operacao,'
            . ' SUM(T014_Valor_Base_ICMS) AS base_icms, SUM(T014_Valor_ICMS) AS icms, SUM(T014_Valor_Base_ICMS_Substituicao) AS base_st, SUM(T014_Valor_ICMS_Substituicao) AS st,'
            . ' SUM(T014_Valor_Base_ICMS / ((100 - T014_Percentual_Reducao_ICMS) / 100)) AS base_sem_reducao'
            . ' FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id WHERE T014_T013_Id IN (%s)'
            . ' GROUP BY T014_T013_Id, T014_Flag_Situacao_Tributaria, D006_Codigo_CFOP, T014_Aliquota_ICMS ORDER BY T014_T013_Id, T014_Flag_Situacao_Tributaria, D006_Codigo_CFOP, T014_Aliquota_ICMS',
            $ids,
        );
        $valor = $arquivo->valor(...);
        $linhas = array();
        foreach ($contas as $conta) {
            $comIcms = $conta['credita_icms'] === 'S';
            $linhas[] = Texto::registro(array(
                'C500', '0', '1', $conta['participante'], $conta['tipo'] === '6' ? '06' : '66', $conta['situacao'] ?: '00', $conta['serie'], '', $conta['classe'], $conta['numero'],
                Texto::data(substr((string) $conta['emissao'], 0, 10)), Texto::data((string) $conta['entrada']),
                $valor((float) $conta['produtos'] + (float) $conta['despesas'] + (float) $conta['mao_de_obra'] - (float) $conta['desconto']),
                $valor($conta['desconto']), $valor($conta['produtos']), $valor($conta['mao_de_obra']), $valor(0), $valor($conta['despesas']),
                $valor($comIcms ? $conta['base_icms'] : 0), $valor($comIcms ? $conta['icms'] : 0), $valor($comIcms ? $conta['base_st'] : 0), $valor($comIcms ? $conta['st'] : 0), '',
                $valor($conta['credita_pis'] === 'S' ? $conta['pis'] : 0), $valor($conta['credita_cofins'] === 'S' ? $conta['cofins'] : 0),
                $conta['ligacao'], $conta['tensao'], $conta['chave'], in_array($conta['finalidade'], array('1', '3'), true) ? $conta['finalidade'] : '', '', '', '', $conta['conta'], '', '', '', '', '', $valor(0), $valor(0),
            ));
            $observacao = $observacoes[$conta['id']][0] ?? array('codigo' => '', 'descricao' => '');
            foreach ($totais[$conta['id']] ?? array() as $total) {
                if ((string) $observacao['codigo'] !== '') {
                    $arquivo->observacoes[(string) $observacao['codigo']] ??= (string) $observacao['descricao'];
                }
                $linhas[] = Texto::registro(array(
                    'C590', $total['cst'], Texto::codigo($total['cfop']), $valor($total['aliquota']), $valor($total['operacao']), $valor($total['base_icms']), $valor($total['icms']), $valor($total['base_st']), $valor($total['st']),
                    $valor(max(0.0, (float) $total['base_sem_reducao'] - (float) $total['base_icms'])), $observacao['codigo'],
                ));
            }
        }
        return $linhas;
    }

    /**
     * As linhas da consulta, agrupadas pela nota. O %s da consulta recebe os marcadores do lote.
     *
     * @return array<int|string, list<array<string, ?string>>>
     */
    private static function porNota(Arquivo $arquivo, string $sql, array $ids, string $grupo = 'nota'): array
    {
        $porNota = array();
        foreach (array_chunk($ids, self::LOTE) as $lote) {
            foreach ($arquivo->ler(sprintf($sql, implode(', ', array_fill(0, count($lote), '?'))), $lote) as $linha) {
                $porNota[$linha[$grupo]][] = $linha;
            }
        }
        return $porNota;
    }
}
