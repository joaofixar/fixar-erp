<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/** Bloco D: os conhecimentos de transporte e as contas de comunicação (bloco_D.php). Onde o Hardness não ordena, a ordem é a do código. */
final class BlocoD
{
    /** O modelo da conta, por T013_Tipo. */
    private const COMUNICACAO = array('7' => '21', '8' => '22');
    private const FINALIDADE_DA_NFCOM = array('1' => '0', '3' => '4');

    public static function linhas(Arquivo $arquivo): array
    {
        $ctes = self::lerConhecimentos($arquivo);
        $contas = self::lerContas($arquivo);
        // O Hardness não conta a NFCom (tipo 12) como movimento: só com ela, o bloco sai vazio (bloco_D.php:17-33).
        $linhas = $ctes === array() && array_filter($contas, static fn (array $conta): bool => $conta['tipo'] !== '12') === array()
            ? array('|D001|1|')
            : array('|D001|0|', ...self::conhecimentos($arquivo, $ctes), ...self::contas($arquivo, $contas, (string) (end($ctes)['subserie'] ?? '')));
        $linhas[] = '|D990|' . (count($linhas) + 1) . '|';
        return $linhas;
    }

    /** bloco_D.php:52-104. A transportadora vem pelo CNPJ: cadastrada duas vezes, o conhecimento sai duas vezes. */
    private static function lerConhecimentos(Arquivo $arquivo): array
    {
        $data = "IF(T084_Flag_Entrada_Saida = 'E', T084_Data_Lancamento, T084_Data_Emissao)";
        return $arquivo->ler(
            "SELECT transportadora.D024_Id AS transportadora, IF(T084_Flag_Entrada_Saida = 'E', transportadora.D024_Cnpj, T084_Emitente_CNPJ) AS cnpj, C004_Cnpj AS cnpj_empresa, T084_Modelo AS modelo, T084_Situacao AS situacao,"
            . " T084_Serie AS serie, T084_Subserie AS subserie, T084_Tipo_Conhecimento AS tipo_cte, T084_Indicador_Tipo_Frete AS tipo_frete, T084_Numero_Conhecimento AS numero, T084_Chave_Acesso_Cte AS chave, T084A_Chave_Acesso_Cte_Original AS original,"
            . " T084_Data_Emissao AS emissao, $data AS lancamento, T084_Valor_Conhecimento AS valor, T084_Valor_Base_ICMS AS base_icms, T084_Aliquota_ICMS AS aliquota, T084_Valor_ICMS AS icms,"
            . ' conta.D014_Codigo_Plano_Conta_Fiscal AS conta, conta_cfop.D014_Codigo_Plano_Conta_Fiscal AS conta_cfop, T084_Tipo_Nota AS tipo_nota, D006_Codigo_CFOP AS cfop, D059_Codigo_ST AS cst, D006_Flag_Deb_Crd_ICMS AS credita_icms,'
            . ' origem.D020_Codigo_IBGE AS cidade_origem, destino.D020_Codigo_IBGE AS cidade_destino, cidade_parceiro.D020_Codigo_IBGE AS cidade_parceiro, cidade_empresa.D020_Codigo_IBGE AS cidade_empresa,'
            . ' T084_D024_Tomador_Id AS tomador, T084_D024_Remetente_Id AS remetente, T084_D024_Destinatario_Id AS destinatario, T084_Emitente_CNPJ AS cnpj_emitente, T084_Tomador_CNPJ AS cnpj_tomador'
            . ' FROM T084 LEFT JOIN D022 ON D022_Id = T084_D022_Id LEFT JOIN D024 AS transportadora ON transportadora.D024_Cnpj = D022_Cnpj LEFT JOIN C004 ON C004_Id = T084_C004_Id'
            . ' LEFT JOIN D020 AS origem ON origem.D020_Id = T084_D020_Id_Origem LEFT JOIN D020 AS destino ON destino.D020_Id = T084_D020_Id_Destino LEFT JOIN D020 AS cidade_empresa ON cidade_empresa.D020_Id = C004_D020_Id'
            . ' LEFT JOIN D024 AS parceiro ON parceiro.D024_Id = T084_D024_Id LEFT JOIN D020 AS cidade_parceiro ON cidade_parceiro.D020_Id = parceiro.D024_D020_Id'
            . ' LEFT JOIN D006 ON D006_Id = T084_D006_Id LEFT JOIN D059 ON D059_Id = D006_D059_Id LEFT JOIN D014 AS conta_cfop ON conta_cfop.D014_Id = D006_D014_Id'
            . ' LEFT JOIN T084A ON T084A_T084_Id = T084_Id LEFT JOIN D014 AS conta ON conta.D014_Id = T084A_D014_Id'
            . " WHERE $data BETWEEN ? AND ? AND T084_C004_Id = ? AND T084_Flag_Cancelado != 'S' AND T084_Numero_Protocolo_Cte > 0"
            . " AND T084_Modelo IN ('07', '08', '8B', '09', '10', '11', '26', '27', '57', '67', '63') ORDER BY T084_Id, transportadora.D024_Id",
            $arquivo->dias(),
        );
    }

    /** D100 e D190 (bloco_D.php:106-216). */
    private static function conhecimentos(Arquivo $arquivo, array $ctes): array
    {
        $valor = $arquivo->valor(...);
        $linhas = array();
        foreach ($ctes as $cte) {
            $emitido = Texto::codigo($cte['cnpj']) === Texto::codigo($cte['cnpj_empresa']);
            if ($emitido) {
                $participante = $cte['tomador'];
                $frete = match (true) {
                    in_array($cte['tomador'], array($cte['remetente'], $cte['destinatario']), true) => '1',
                    Texto::codigo($cte['cnpj_emitente']) === Texto::codigo($cte['cnpj_tomador']) => '0',
                    default => '2',
                };
                $cidades = array($cte['cidade_origem'], $cte['cidade_destino']);
            } else {
                $participante = $cte['transportadora'];
                $frete = $cte['tipo_frete'];
                $cidades = $cte['tipo_nota'] === 'EMITIDA' ? array($cte['cidade_empresa'], $cte['cidade_parceiro']) : array($cte['cidade_parceiro'], $cte['cidade_empresa']);
            }
            $comIcms = $emitido || $cte['credita_icms'] === 'S';
            $base = $valor($comIcms ? $cte['base_icms'] : 0);
            $icms = $valor($comIcms ? $cte['icms'] : 0);
            $linhas[] = Texto::registro(array(
                'D100', $emitido ? '1' : '0', $emitido ? '0' : '1', $participante, $cte['modelo'], $cte['situacao'] ?: '00', $cte['serie'], $cte['subserie'], $cte['numero'], $cte['chave'],
                Texto::data((string) $cte['emissao']), Texto::data((string) $cte['lancamento']), $cte['tipo_cte'], $cte['original'], $valor($cte['valor']), '', $frete, $valor($cte['valor']), $base, $icms, '',
                $arquivo->informacaoHerdada, $cte['conta'] ?: $cte['conta_cfop'], ...$cidades,
            ));
            $linhas[] = Texto::registro(array(
                'D190', str_pad(Texto::codigo($cte['cst']), 3, '0', STR_PAD_LEFT), Texto::codigo($cte['cfop']), $valor($comIcms ? $cte['aliquota'] : 0), $valor($cte['valor']), $base, $icms, '0', '',
            ));
        }
        return $linhas;
    }

    private static function lerContas(Arquivo $arquivo): array
    {
        $data = $arquivo->dataDaNotaRecebida;
        return $arquivo->ler(
            'SELECT T013_Id AS id, T013_Tipo AS tipo, T013_D024_Id AS participante, T013_Serie AS serie, T013_Numero_Nota_Fiscal AS numero, T013_Chave_Acesso_Nfe AS chave, T013_Flag_Finalidade_NFe AS finalidade,'
            . " T013_Data_Emissao AS emissao, DATE({$arquivo->dataLancada}) AS entrada, T013_Valor_Total AS total, T013_Valor_Desconto AS desconto, T013_Valor_Total_Produtos AS produtos, T013_Valor_Despesas_Acessorias AS despesas,"
            . ' T013_Valor_Total_Base_ICMS AS base_icms, T013_Valor_Total_ICMS AS icms, T013_Valor_Total_PIS AS pis, T013_Valor_Total_COFINS AS cofins, D014_Codigo_Plano_Conta_Fiscal AS conta, T013_Tipo_Assinante AS assinante, D020_Codigo_IBGE AS cidade,'
            . ' D006_Flag_Deb_Crd_ICMS AS credita_icms, D006_Flag_Deb_Crd_PIS AS credita_pis, D006_Flag_Deb_Crd_COFINS AS credita_cofins'
            . ' FROM T013 LEFT JOIN D006 ON D006_Id = T013_D006_Id LEFT JOIN D014 ON D014_Id = D006_D014_Id LEFT JOIN D024 ON D024_Id = T013_D024_Id LEFT JOIN D020 ON D020_Id = D024_D020_Id'
            // O tipo 12 (NFCom) sai depois dos outros dois.
            . " WHERE $data >= ? AND $data <= ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Flag_Estoque_Finalizado = 'S' AND T013_Tipo IN ('7', '8', '12') ORDER BY T013_Tipo = '12', T013_Id",
            $arquivo->horas(),
        );
    }

    /** D500 e D590 dos modelos 21 e 22, D700 e D730 da NFCom (bloco_D.php:220-523). */
    private static function contas(Arquivo $arquivo, array $contas, string $subserie): array
    {
        $valor = $arquivo->valor(...);
        $totais = $arquivo->totaisDasContas(array_column($contas, 'id'));
        $linhas = array();
        foreach ($contas as $conta) {
            $daConta = $totais[$conta['id']] ?? array();
            $modelo = self::COMUNICACAO[$conta['tipo']] ?? null;
            $comIcms = $conta['credita_icms'] === 'S';
            $datas = array(Texto::data(substr((string) $conta['emissao'], 0, 10)), Texto::data((string) $conta['entrada']));
            $valores = array(
                $valor($conta['total']), $valor($conta['desconto']), $valor($conta['produtos']),
                $valor(array_sum(array_map(floatval(...), array_column($daConta, 'base_sem_reducao'))) - (float) $conta['base_icms']),
                '0,00', $valor($conta['despesas']), $valor($comIcms ? $conta['base_icms'] : 0), $valor($comIcms ? $conta['icms'] : 0), '',
                $valor($conta['credita_pis'] === 'S' ? $conta['pis'] : 0), $valor($conta['credita_cofins'] === 'S' ? $conta['cofins'] : 0),
            );
            $linhas[] = Texto::registro($modelo !== null
                // A série sai vazia, porque o Hardness não a consulta, e a subsérie é a do último D100 (bloco_D.php:290-291).
                ? array('D500', '0', '1', $conta['participante'], $modelo, '00', '', $subserie, $conta['numero'], ...$datas, ...$valores, ...array($conta['conta'], $conta['assinante']))
                : array(
                    'D700', '0', '1', $conta['participante'], '62', '00', $conta['serie'], $conta['numero'], ...$datas, ...$valores,
                    ...array($conta['chave'], self::FINALIDADE_DA_NFCOM[$conta['finalidade']] ?? '', '0', '', '', '', '', '', '', $conta['cidade'], ''),
                ));
            foreach ($daConta as $total) {
                $arquivo->citarObservacao($total);
                // Só o CST com redução informa o valor não tributado.
                $reducao = in_array(substr((string) $total['cst'], -2), array('20', '70', '90'), true) ? (float) $total['base_sem_reducao'] - (float) $total['base_icms'] : 0;
                // A CFOP sai com o ponto, como no Hardness (bloco_D.php:354 e 506).
                $linhas[] = Texto::registro(array(
                    $modelo !== null ? 'D590' : 'D730', $total['cst'], $total['cfop'], $valor($total['aliquota']), $valor($total['operacao_liquida']), $valor($total['base_icms']), $valor($total['icms']),
                    ...($modelo !== null ? array('0,00', '0,00') : array()), ...array($valor($reducao), $total['codigo']),
                ));
            }
        }
        return $linhas;
    }
}
