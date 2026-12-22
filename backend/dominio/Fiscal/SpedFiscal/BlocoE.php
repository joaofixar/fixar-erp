<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/**
 * Bloco E: a apuração do ICMS, do ICMS ST por estado, do DIFAL e do FCP, e do IPI (bloco_E.php). Os totais seguem
 * as consultas do Hardness, que não olham os mesmos documentos dos blocos C e D: o que não fecha vira pendência.
 */
final class BlocoE
{
    private const EMITIDA = "T007_Data_Emissao >= ? AND T007_Data_Emissao <= ? AND T007_C004_Id = ? AND T007_Flag_Cancelada != 'S' AND T007_Numero_Protocolo_Nfe > 0";
    private const DA_EMITIDA = ' FROM T008 INNER JOIN T007 ON T007_Id = T008_T007_Id INNER JOIN D006 ON D006_Id = ';
    /** A CFOP que debita. A 1605 e a 5605 transferem saldo, e contam do lado contrário também. */
    private const SAIDA = "(D006_Codigo_CFOP LIKE '5%' OR D006_Codigo_CFOP LIKE '6%' OR D006_Codigo_CFOP LIKE '7%' OR D006_Codigo_CFOP IN ('1.605', '1605'))";
    private const ENTRADA = "(D006_Codigo_CFOP LIKE '1%' OR D006_Codigo_CFOP LIKE '2%' OR D006_Codigo_CFOP LIKE '3%' OR D006_Codigo_CFOP IN ('5.605', '5605'))";
    /** Os grupos do código de ajuste: o terceiro caractere. */
    private const ICMS = '0';
    private const ST = '1';
    private const DIFAL = '2';
    private const FCP = '3';
    private const SEM_AJUSTE = array('totais' => array(0.0, 0.0, 0.0, 0.0, 0.0, 0.0), 'registros' => array());

    /** @param list<string> $documentos as linhas dos blocos C e D, para conferir os totais */
    public static function linhas(Arquivo $arquivo, array $documentos): array
    {
        $ajustes = $arquivo->pedido['gerarBlocoEDetalhado'] === 'S' ? self::ajustes($arquivo) : array();
        $linhas = array(
            '|E001|0|',
            ...self::icms($arquivo, $ajustes[self::ICMS][''] ?? self::SEM_AJUSTE, $documentos),
            ...self::st($arquivo, $ajustes[self::ST] ?? array()),
            ...self::difal($arquivo, $ajustes[self::DIFAL] ?? array(), $ajustes[self::FCP] ?? array()),
            ...self::ipi($arquivo, $documentos),
        );
        $linhas[] = '|E990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    /** E100, E110, E111 e E116 (bloco_E.php:404-597). */
    private static function icms(Arquivo $arquivo, array $ajuste, array $documentos): array
    {
        $data = $arquivo->dataDaNotaRecebida;
        $debitos = max(0.0, self::soma(
            $arquivo,
            'debitos_icms',
            'SELECT SUM(T008_Valor_ICMS) AS debitos_icms' . self::DA_EMITIDA . 'T008_D006_Id WHERE ' . self::EMITIDA . " AND T007_Flag_ACP IN ('1', '6') AND " . self::SAIDA,
            $arquivo->dias(),
        ));
        // O UNION é do Hardness (bloco_E.php:442-480): duas somas iguais contam uma vez só.
        $creditos = max(0.0, self::soma(
            $arquivo,
            'creditos_icms',
            'SELECT SUM(total) AS creditos_icms FROM (SELECT SUM(T008_Valor_ICMS) AS total' . self::DA_EMITIDA . 'T007_D006_Id WHERE ' . self::EMITIDA . " AND T007_Flag_ACP IN ('1', '6') AND " . self::ENTRADA
            . " UNION SELECT SUM(T014_Valor_ICMS) FROM T014 INNER JOIN T013 ON T013_Id = T014_T013_Id INNER JOIN D006 ON D006_Id = T014_D006_Id WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S'"
            . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo = '6') AND T013_Flag_Estoque_Finalizado = 'S' AND D006_Flag_Deb_Crd_ICMS = 'S' AND " . self::ENTRADA
            . " UNION SELECT SUM(T084_Valor_ICMS) FROM T084 INNER JOIN D006 ON D006_Id = T084_D006_Id WHERE T084_Data_Lancamento >= ? AND T084_Data_Lancamento <= ? AND T084_C004_Id = ? AND T084_Flag_Cancelado != 'S'"
            . " AND T084_Numero_Protocolo_Cte > 0 AND T084_Modelo IN ('07', '08', '8B', '09', '10', '11', '26', '27', '57', '67', '63') AND D006_Flag_Deb_Crd_ICMS = 'S') AS creditos",
            array(...$arquivo->dias(), ...$arquivo->horas(), ...$arquivo->dias()),
        ));
        self::conferir($arquivo, 'ICMS', $debitos, $creditos, $documentos, array('C190' => 6, 'C590' => 6, 'D190' => 6, 'D590' => 6, 'D730' => 6));

        [$debito, $estornoDeCredito, $credito, $estornoDeDebito, $deducao, $extra] = $ajuste['totais'];
        $saldo = $debitos + $debito + $estornoDeCredito - ($creditos + $credito + $estornoDeDebito);
        $devedor = max(0.0, $saldo);
        $valor = $arquivo->valor(...);
        return array(
            Texto::registro(array('E100', ...self::periodo($arquivo))),
            Texto::registro(array('E110', ...array_map($valor, array($debitos, 0, $debito, $estornoDeCredito, $creditos, 0, $credito, $estornoDeDebito, 0, $devedor, $deducao, $devedor - $deducao, max(0.0, -$saldo), $extra)))),
            ...self::detalhe($arquivo, 'E111', 'E113', $ajuste),
            ...array(self::obrigacao($arquivo, 'E116', '000', $devedor - $deducao)),
        );
    }

    /** E200 a E250, por estado de quem recebe a mercadoria (bloco_E.php:600-818). */
    private static function st(Arquivo $arquivo, array $ajustes): array
    {
        $data = $arquivo->dataDaNotaRecebida;
        $daNota = self::DA_EMITIDA . 'T007_D006_Id LEFT JOIN D024 ON D024_Id = T007_D024_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id WHERE ' . self::EMITIDA;
        $estados = $arquivo->ler(
            'SELECT D018_UF AS uf, MIN(D018_Id) AS estado, SUM(IF(' . self::SAIDA . ', T008_Valor_ICMS_Substituicao_Retencao, 0)) AS retencao,'
            . " SUM(IF(D006_Flag_Venda_Compra_Outros = 'DV' AND D018_UF != '', T008_Valor_ICMS_Substituicao_Retencao, 0)) AS devolucao"
            . $daNota . " AND T007_Flag_ACP IN ('1', '6') GROUP BY D018_UF HAVING SUM(" . self::SAIDA . ') > 0 ORDER BY D018_UF',
            $arquivo->dias(),
        );
        if ($estados === array()) {
            return array();
        }
        $entradas = array_column($arquivo->ler(
            'SELECT D018_UF AS uf, SUM(T014_Valor_ICMS_Substituicao) AS entrada_st FROM T014 INNER JOIN T013 ON T013_Id = T014_T013_Id INNER JOIN D006 ON D006_Id = T014_D006_Id INNER JOIN D024 ON D024_Id = T013_D024_Id INNER JOIN D018 ON D018_Id = D024_D018_Id'
            . " WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Numero_Protocolo_Nfe > 0 AND T013_Tipo = '1' AND T013_Flag_Estoque_Finalizado = 'S'"
            . " AND (D006_Codigo_CFOP LIKE '1%' OR D006_Codigo_CFOP LIKE '2%') GROUP BY D018_UF",
            $arquivo->horas(),
        ), 'entrada_st', 'uf');
        $obrigacoes = array();
        // Aqui o Hardness não filtra o modelo da nota (bloco_E.php:743-754).
        foreach ($arquivo->ler(
            "SELECT D018_UF AS uf, D006_Flag_Estado AS no_estado, SUM(T008_Valor_ICMS_Substituicao_Retencao) AS obrigacao$daNota AND " . self::SAIDA . " AND D018_UF != '' GROUP BY D018_UF, D006_Flag_Estado ORDER BY D018_UF, D006_Flag_Estado",
            $arquivo->dias(),
        ) as $obrigacao) {
            $obrigacoes[$obrigacao['uf']][] = $obrigacao;
        }

        $valor = $arquivo->valor(...);
        $linhas = array();
        foreach ($estados as $estado) {
            $uf = (string) $estado['uf'];
            $arquivo->estados[] = (string) $estado['estado'];
            $ajuste = $ajustes[$uf] ?? self::SEM_AJUSTE;
            [$debito, $credito, $deducao, $extra] = self::agrupar($ajuste);
            $entrada = (float) ($entradas[$uf] ?? 0);
            $retencao = (float) $estado['retencao'];
            $devolucao = (float) $estado['devolucao'];
            $saldo = $retencao + $debito - ($devolucao + $entrada + $credito);
            $devedor = max(0.0, $saldo);
            array_push(
                $linhas,
                Texto::registro(array('E200', $uf, ...self::periodo($arquivo))),
                Texto::registro(array(
                    'E210', $retencao > 0 ? '1' : '0',
                    ...array_map($valor, array(0, $devolucao, 0, $entrada + $credito, 0, $retencao, $debito, 0, $devedor, $deducao, $devedor - $deducao, max(0.0, -$saldo), $extra)),
                )),
                ...self::detalhe($arquivo, 'E220', 'E240', $ajuste),
            );
            foreach ($obrigacoes[$uf] ?? array() as $obrigacao) {
                $linhas[] = self::obrigacao($arquivo, 'E250', $obrigacao['no_estado'] === 'D' ? '002' : '999', max(0.0, (float) $obrigacao['obrigacao'] - $devolucao - $entrada));
            }
        }
        return $linhas;
    }

    /** E300 a E316, a partilha com o estado de destino (bloco_E.php:821-1000). */
    private static function difal(Arquivo $arquivo, array $doDifal, array $doFcp): array
    {
        $soma = static fn (string $sentido, string $coluna): string => "SUM(IF(T007_Flag_Entrada_Saida = '$sentido', $coluna, 0))";
        $estados = $arquivo->ler(
            'SELECT D018_UF AS uf, ' . $soma('S', 'T007_Valor_Total_Partilha_ICMS_Destino') . ' AS icms_destino, ' . $soma('S', 'T007_Valor_Total_FCP_Partilha') . ' AS fcp_destino,'
            . ' ' . $soma('E', 'T007_Valor_Total_Partilha_ICMS_Destino') . ' AS icms_devolvido, ' . $soma('E', 'T007_Valor_Total_FCP_Partilha') . ' AS fcp_devolvido'
            . ' FROM T007 INNER JOIN D024 ON D024_Id = T007_D024_Id INNER JOIN D018 ON D018_Id = D024_D018_Id WHERE ' . self::EMITIDA . " AND T007_Flag_ACP = '6' AND D018_UF != 'EX' GROUP BY D018_UF ORDER BY D018_UF",
            $arquivo->dias(),
        );
        $linhas = array();
        foreach ($estados as $estado) {
            $difal = $doDifal[$estado['uf']] ?? self::SEM_AJUSTE;
            $fcp = $doFcp[$estado['uf']] ?? self::SEM_AJUSTE;
            [$camposDoDifal, $recolherDoDifal] = self::partilha($arquivo, (float) $estado['icms_destino'], (float) $estado['icms_devolvido'], $difal);
            [$camposDoFcp, $recolherDoFcp] = self::partilha($arquivo, (float) $estado['fcp_destino'], (float) $estado['fcp_devolvido'], $fcp);
            $comMovimento = (float) $estado['icms_destino'] > 0 || (float) $estado['fcp_destino'] > 0 || $difal['registros'] !== array() || $fcp['registros'] !== array();
            array_push(
                $linhas,
                Texto::registro(array('E300', $estado['uf'], ...self::periodo($arquivo))),
                Texto::registro(array('E310', $comMovimento ? '1' : '0', ...$camposDoDifal, ...$camposDoFcp)),
                ...self::detalhe($arquivo, 'E311', 'E313', $difal),
                ...self::detalhe($arquivo, 'E311', 'E313', $fcp),
                ...array(self::obrigacao($arquivo, 'E316', '000', $recolherDoDifal + $recolherDoFcp)),
            );
        }
        return $linhas;
    }

    /** Os dez campos do E310 que valem para o DIFAL e para o FCP, e o total a recolher. */
    private static function partilha(Arquivo $arquivo, float $destino, float $devolvido, array $ajuste): array
    {
        [$debito, $credito, $deducao, $extra] = self::agrupar($ajuste);
        $devedor = max(0.0, $destino + $debito - ($devolvido + $credito));
        $recolher = max(0.0, $devedor - $deducao);
        $transportar = max(0.0, $devolvido + $credito + $deducao - ($destino + $debito));
        return array(array_map($arquivo->valor(...), array(0, $destino, $debito, $devolvido, $credito, $devedor, $deducao, $recolher, $transportar, $extra)), $recolher + $extra);
    }

    /**
     * E500 a E520 (bloco_E.php:1003-1196). O Hardness só os geraria para a indústria, mas testa a atividade
     * antes de o bloco 0 preenchê-la: saem sempre.
     */
    private static function ipi(Arquivo $arquivo, array $documentos): array
    {
        $data = $arquivo->dataDaNotaRecebida;
        $recebida = " FROM T014 INNER JOIN T013 ON T013_Id = T014_T013_Id INNER JOIN D006 ON D006_Id = T014_D006_Id WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S'"
            . " AND T013_Flag_Estoque_Finalizado = 'S' AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo = '5') AND ";
        $emitida = self::DA_EMITIDA . 'T008_D006_Id WHERE ' . self::EMITIDA . ' AND ';
        $credita = static fn (string $coluna): string => "SUM(IF(D006_Flag_Credita_IPI != 'S', 0, $coluna))";
        $cfop = "REPLACE(REPLACE(REPLACE(D006_Codigo_CFOP, '.', ''), ',', ''), '-', '') AS cfop, ";
        $cst = static fn (string $coluna): string => "COALESCE(LPAD($coluna, 2, '0'), '') AS cst, ";
        $comecaPor123 = "(D006_Codigo_CFOP LIKE '1%' OR D006_Codigo_CFOP LIKE '2%' OR D006_Codigo_CFOP LIKE '3%')";
        $grupos = $arquivo->ler(
            'SELECT cfop, cst, SUM(contabil) AS contabil, SUM(base) AS base, SUM(ipi) AS ipi FROM ('
            . 'SELECT MIN(T007_Id) AS id, ' . $cfop . $cst('T008_Situacao_Tributaria_IPI') . 'SUM(T008_Valor_Total_Preco) AS contabil, SUM(T008_Valor_Base_IPI) AS base, SUM(T008_Valor_IPI) + SUM(T008_Valor_IPI_Devolucao) AS ipi'
            . $emitida . self::SAIDA . ' GROUP BY D006_Codigo_CFOP, T008_Situacao_Tributaria_IPI'
            . ' UNION SELECT MIN(T007_Id), ' . $cfop . $cst('T008_Situacao_Tributaria_IPI') . 'SUM(T008_Valor_Total_Preco), ' . $credita('T008_Valor_Base_IPI') . ', ' . $credita('T008_Valor_IPI') . ' + ' . $credita('T008_Valor_IPI_Devolucao')
            . $emitida . $comecaPor123 . ' GROUP BY D006_Codigo_CFOP, T008_Situacao_Tributaria_IPI'
            . ' UNION SELECT MIN(T013_Id), ' . $cfop . $cst('T014_Situacao_Tributaria_IPI') . 'SUM(T014_Valor_Total_Custo), ' . $credita('T014_Valor_Base_IPI') . ', ' . $credita('T014_Valor_IPI')
            . $recebida . $comecaPor123 . ' GROUP BY D006_Codigo_CFOP, T014_Situacao_Tributaria_IPI'
            . ') AS documentos GROUP BY cfop, cst ORDER BY cfop, cst',
            array(...$arquivo->dias(), ...$arquivo->dias(), ...$arquivo->horas()),
        );
        $debitos = max(0.0, self::soma($arquivo, 'debitos_ipi', 'SELECT SUM(T008_Valor_IPI) AS debitos_ipi' . $emitida . self::SAIDA, $arquivo->dias()));
        // O mesmo UNION do ICMS (bloco_E.php:1144-1171).
        $creditos = max(0.0, self::soma(
            $arquivo,
            'creditos_ipi',
            'SELECT SUM(total) AS creditos_ipi FROM (SELECT ' . $credita('T008_Valor_IPI') . ' + ' . $credita('T008_Valor_IPI_Devolucao') . ' AS total' . $emitida . "T007_Flag_ACP IN ('6', '8') AND " . self::ENTRADA
            . ' UNION SELECT ' . $credita('T014_Valor_IPI') . $recebida . self::ENTRADA . ') AS creditos',
            array(...$arquivo->dias(), ...$arquivo->horas()),
        ));
        self::conferir($arquivo, 'IPI', $debitos, $creditos, $documentos, array('C190' => 10));

        $valor = $arquivo->valor(...);
        return array(
            Texto::registro(array('E500', '0', ...self::periodo($arquivo))),
            ...array_map(static fn (array $grupo): string => Texto::registro(array('E510', Texto::codigo($grupo['cfop']), $grupo['cst'], $valor($grupo['contabil']), $valor($grupo['base']), $valor($grupo['ipi']))), $grupos),
            ...array(Texto::registro(array('E520', '0', $valor($debitos), $valor($creditos), '0', '0', $valor(max(0.0, $creditos - $debitos)), $valor(max(0.0, $debitos - $creditos))))),
        );
    }

    /**
     * Os ajustes da apuração lançados nas notas, por grupo e estado (bloco_E.php:21-324). O código é a UF, o grupo,
     * a utilização e quatro algarismos; o de documento fiscal tem outro tamanho e vai no C197.
     */
    private static function ajustes(Arquivo $arquivo): array
    {
        $data = $arquivo->dataDaNotaRecebida;
        $campos = static fn (string $nota, string $modelo, string $chave): string => 'SELECT D189_Codigo_Ajuste AS codigo, D189_Descricao_Ajuste AS descricao, T298_Descricao_Complementar_Ajuste AS complemento, T298_Valor_ICMS AS valor, D018_UF AS uf,'
            . " {$nota}_D024_Id AS participante, $modelo AS modelo, {$nota}_Serie AS serie, {$nota}_Numero_Nota_Fiscal AS numero, {$nota}_Data_Emissao AS emissao, {$nota}_Chave_Acesso_Nfe AS chave, D001_Id AS produto, D001_Codigo_Produto AS codigo_produto, $chave AS origem, T298_Id AS id"
            . " FROM T298 INNER JOIN D189 ON D189_Id = T298_D189_Id INNER JOIN T297 ON T297_Id = T298_T297_Id INNER JOIN $nota ON {$nota}_Id = T297_{$nota}_Id LEFT JOIN D024 ON D024_Id = {$nota}_D024_Id LEFT JOIN D018 ON D018_Id = D024_D018_Id";
        $produto = static fn (string $item): string => " LEFT JOIN $item ON {$item}_Id = T298_{$item}_Id LEFT JOIN D009 ON D009_Id = {$item}_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE ";
        $linhas = $arquivo->ler(
            'SELECT * FROM (' . $campos('T007', "IF(T007_Flag_ACP = '6', '55', '65')", '0') . $produto('T008') . self::EMITIDA . " AND T007_Flag_ACP IN ('6', '8')"
            . ' UNION ALL ' . $campos('T013', "IF(T013_Tipo = '1', '55', '01')", '1') . $produto('T014') . "$data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Flag_Estoque_Finalizado = 'S'"
            . " AND ((T013_Tipo = '1' AND T013_Numero_Protocolo_Nfe > 0) OR T013_Tipo = '5')) AS ajustes ORDER BY origem, id",
            array(...$arquivo->dias(), ...$arquivo->horas()),
        );
        $ajustes = array();
        foreach ($linhas as $linha) {
            $codigo = trim((string) $linha['codigo']);
            $valor = (float) $linha['valor'];
            if ($valor <= 0 || !preg_match('/^[A-Z]{2}([0-3])([0-5])[0-9]{4}$/', $codigo, $partes)) {
                continue;
            }
            if ((string) $linha['participante'] !== '') {
                $arquivo->participantes[$linha['participante']] = true;
            }
            if ((string) $linha['produto'] !== '') {
                $arquivo->produtos[$linha['produto']] ??= (string) $linha['codigo_produto'];
            }
            $uf = $partes[1] === self::ICMS ? '' : trim((string) $linha['uf']);
            if ($partes[1] !== self::ICMS && in_array($uf, array('', 'EX'), true)) {
                continue;
            }
            $ajustes[$partes[1]][$uf] ??= self::SEM_AJUSTE;
            $ajuste = &$ajustes[$partes[1]][$uf];
            $ajuste['totais'][(int) $partes[2]] += $valor;
            $ajuste['registros'][$codigo] ??= array('descricao' => Texto::espacos(trim((string) $linha['complemento']) ?: $linha['descricao']), 'valor' => 0.0, 'documentos' => array());
            $ajuste['registros'][$codigo]['valor'] += $valor;
            $ajuste['registros'][$codigo]['documentos'][] = $linha;
            ksort($ajuste['registros']);
            unset($ajuste);
        }
        return $ajustes;
    }

    /** O ajuste e os documentos dele. O E313 traz a chave antes da data. */
    private static function detalhe(Arquivo $arquivo, string $registro, string $filho, array $ajuste): array
    {
        $linhas = array();
        foreach ($ajuste['registros'] as $codigo => $total) {
            $linhas[] = Texto::registro(array($registro, $codigo, $total['descricao'], $arquivo->valor($total['valor'])));
            foreach ($total['documentos'] as $documento) {
                $inicio = array($filho, $documento['participante'], $documento['modelo'], trim((string) $documento['serie']), '', trim((string) $documento['numero']));
                $data = Texto::data(substr((string) $documento['emissao'], 0, 10));
                $chave = Texto::codigo($documento['chave']);
                $item = array(trim((string) $documento['codigo_produto']), $arquivo->valor($documento['valor']));
                $linhas[] = Texto::registro($filho === 'E313' ? array(...$inicio, $chave, $data, ...$item) : array(...$inicio, $data, ...$item, ...array($chave)));
            }
        }
        return $linhas;
    }

    /** Fora do ICMS próprio, o estorno soma com o outro lado: débito, crédito, dedução e o que é extra-apuração. */
    private static function agrupar(array $ajuste): array
    {
        $totais = $ajuste['totais'];
        return array($totais[0] + $totais[1], $totais[2] + $totais[3], $totais[4], $totais[5]);
    }

    private static function periodo(Arquivo $arquivo): array
    {
        return array(Texto::data($arquivo->pedido['dataInicial']), Texto::data($arquivo->pedido['dataFinal']));
    }

    private static function obrigacao(Arquivo $arquivo, string $registro, string $codigo, float $valor): string
    {
        ['dataInicial' => $inicio, 'dataFinal' => $fim] = $arquivo->pedido;
        return Texto::registro(array(
            $registro, $codigo, $arquivo->valor($valor),
            // O vencimento é o primeiro dia do período: o Hardness passa a data como formato do date() (bloco_E.php:558).
            Texto::data($inicio),
            trim(($arquivo->opcoes['CodigoReceitaSPED'] ?? '') ?: '100099'), '', '', '', '',
            substr($inicio, 5, 2) . substr($fim, 0, 4),
        ));
    }

    /** O validador da Receita soma o imposto dos registros analíticos; $posicoes diz o campo dele em cada um. */
    private static function conferir(Arquivo $arquivo, string $imposto, float $debitos, float $creditos, array $documentos, array $posicoes): void
    {
        $somas = array('débito' => 0.0, 'crédito' => 0.0);
        foreach ($documentos as $linha) {
            $campos = explode('|', trim($linha, '|'));
            if (isset($posicoes[$campos[0]])) {
                $cfop = Texto::codigo($campos[2]);
                $lado = $cfop === '1605' || (in_array($cfop[0] ?? '', array('5', '6', '7'), true) && $cfop !== '5605') ? 'débito' : 'crédito';
                $somas[$lado] += (float) str_replace(',', '.', $campos[$posicoes[$campos[0]]]);
            }
        }
        foreach (array('débito' => $debitos, 'crédito' => $creditos) as $lado => $apurado) {
            if (round($apurado - $somas[$lado], 2) != 0) {
                $arquivo->pendencias[] = "O $lado de $imposto da apuração ({$arquivo->valor($apurado)}) difere da soma dos documentos ({$arquivo->valor($somas[$lado])}).";
            }
        }
    }

    private static function soma(Arquivo $arquivo, string $coluna, string $sql, array $valores): float
    {
        return (float) ($arquivo->ler($sql, $valores)[0][$coluna] ?? 0);
    }
}
