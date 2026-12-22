<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

/**
 * Bloco G: o crédito do ICMS do ativo imobilizado, em parcelas (bloco_G.php), com os cadastros dele no bloco 0.
 * Só lê. A baixa, que o Hardness tentava na geração (fiscal.php:371-377), é um comando da tela.
 */
final class Ciap
{
    /** Os meses do início da apropriação até hoje, e não até o fim do período: assim conta o Hardness (bloco_G.php:503). */
    private const PARCELA = "PERIOD_DIFF(DATE_FORMAT(CURDATE(), '%Y%m'), DATE_FORMAT(T316_Data_Inicio_Apropriacao_Credito, '%Y%m'))";

    public static function linhas(Arquivo $arquivo): array
    {
        $arquivo->ativos = $arquivo->pedido['gerarBlocoG'] === 'S' ? self::ativos($arquivo, self::PARCELA . ' BETWEEN 1 AND T316_Numero_Parcelas_Apropriacao') : array();
        if ($arquivo->ativos === array()) {
            return array('|G001|1|', '|G990|2|');
        }
        ['dataInicial' => $inicio, 'dataFinal' => $fim] = $arquivo->pedido;
        $linhas = array();
        $saldo = $parcelas = $soma = 0.0;
        foreach ($arquivo->ativos as $ativo) {
            $atual = (int) $ativo['parcela_atual'];
            $ultima = $atual > 1 && $atual >= (int) $ativo['parcelas'];
            // O Hardness marca SI na primeira parcela e na última, e IM nas do meio (bloco_G.php:507-513).
            $tipo = $atual === 1 || $ultima ? 'SI' : 'IM';
            $parcela = (float) $ativo['valor'] / (int) $ativo['parcelas'];
            $saldo += $tipo === 'SI' ? (float) $ativo['valor'] : 0;
            $parcelas += $parcela;
            $soma += round($parcela, 2);
            $icms = array(Texto::decimal($ativo['valor'], 2), '0,00', '0,00', '0,00');
            $documento = array(
                Texto::registro(array('G130', '1', $ativo['participante'], '55', $ativo['serie'], $ativo['numero'], $ativo['chave'], Texto::data(substr((string) $ativo['emissao'], 0, 10)), '')),
                Texto::registro(array('G140', '1', $ativo['codigo'], Texto::decimal($ativo['quantidade'], 5), $ativo['unidade'], ...$icms)),
            );
            array_push($linhas, Texto::registro(array('G125', self::bem($ativo), Texto::data($inicio), $tipo, ...$icms, ...array((string) $atual, Texto::decimal($parcela, 2)))), ...$documento);
            if ($ultima) {
                array_push($linhas, Texto::registro(array('G125', self::bem($ativo), Texto::data($inicio), 'BA', '', '', '', '', '', '')), ...$documento);
            }
            if ((string) $ativo['participante'] !== '') {
                $arquivo->participantes[$ativo['participante']] = true;
            }
            if ((string) $ativo['produto'] !== '') {
                $arquivo->produtos[$ativo['produto']] ??= (string) $ativo['codigo'];
            }
        }
        if (round($parcelas - $soma, 2) != 0) {
            $arquivo->pendencias[] = 'A soma das parcelas do CIAP (' . Texto::decimal($parcelas, 2) . ') difere da soma dos bens (' . Texto::decimal($soma, 2) . ').';
        }
        if ($arquivo->ativos[0]['mes_anterior'] !== substr($fim, 0, 7)) {
            $arquivo->pendencias[] = 'O bloco G conta as parcelas até hoje, e o período não é o do mês passado: confira as parcelas do CIAP.';
        }
        $saidas = $arquivo->ler(
            'SELECT SUM(IF(T007_Valor_Total_ICMS > 0, T007_Valor_Total, 0)) AS saidas_tributadas, SUM(T007_Valor_Total) AS saidas FROM T007 WHERE T007_Data_Emissao >= ? AND T007_Data_Emissao <= ? AND T007_C004_Id = ?'
            . " AND T007_Numero_Protocolo_Nfe > 0 AND T007_Flag_ACP IN ('6', '8') AND T007_Flag_Entrada_Saida = 'S' AND NOT (T007_Flag_Cancelada = 'S' AND T007_Flag_ACP = '8')",
            $arquivo->dias(),
        )[0];
        $indice = (float) $saidas['saidas'] > 0 ? (float) $saidas['saidas_tributadas'] / (float) $saidas['saidas'] : 0.0;
        return array(
            '|G001|0|',
            Texto::registro(array(
                'G110', Texto::data($inicio), Texto::data($fim), Texto::decimal($saldo, 2), Texto::decimal($parcelas, 2),
                Texto::decimal($saidas['saidas_tributadas'], 2), Texto::decimal($saidas['saidas'], 2), Texto::decimal($indice, 8), Texto::decimal($parcelas * $indice, 2), '0,00',
            )),
            ...$linhas,
            ...array('|G990|' . (count($linhas) + 3) . '|'),
        );
    }

    /** O 0300 e o 0305 de cada ativo (bloco_0.php:722-811). */
    public static function bens(Arquivo $arquivo): array
    {
        $linhas = array();
        foreach ($arquivo->ativos as $ativo) {
            array_push(
                $linhas,
                Texto::registro(array('0300', self::bem($ativo), '1', $ativo['descricao'], '', $ativo['conta'], $ativo['parcelas'])),
                Texto::registro(array('0305', $ativo['centro_id'], $ativo['utilizacao'], '')),
            );
            foreach (array('conta' => 'conta contábil', 'centro_id' => 'centro de custo') as $campo => $nome) {
                if ((string) $ativo[$campo] === '') {
                    $arquivo->pendencias[] = 'O ativo ' . self::bem($ativo) . ' não tem ' . $nome . ' na natureza de operação.';
                }
            }
        }
        return $linhas;
    }

    /** O 0500 e o 0600 do que os ativos citam. O Hardness escreve só o primeiro de cada, mesmo vazio (bloco_0.php:891-953). */
    public static function contas(Arquivo $arquivo): array
    {
        $contas = $centros = array();
        foreach ($arquivo->ativos as $ativo) {
            if ((string) $ativo['conta'] !== '') {
                $contas[$ativo['conta_id']] = Texto::registro(array('0500', Texto::data((string) $ativo['conta_data']), '01', 'A', '1', $ativo['conta'], $ativo['conta_nome']));
            }
            if ((string) $ativo['centro_id'] !== '') {
                $centros[$ativo['centro_id']] = Texto::registro(array('0600', '10102012', $ativo['centro_id'], $ativo['centro']));
            }
        }
        ksort($contas);
        ksort($centros);
        return array(...array_values($contas), ...array_values($centros));
    }

    /** Os ativos que chegaram à última parcela, inclusive os de meses passados: a baixa do Hardness nunca gravou. */
    public static function terminados(Arquivo $arquivo, bool $travar): array
    {
        return self::ativos($arquivo, self::PARCELA . ' >= T316_Numero_Parcelas_Apropriacao', $travar);
    }

    /** O código no controle patrimonial ou, sem ele, o do produto. */
    public static function bem(array $ativo): string
    {
        return trim((string) ($ativo['bem'] ?: $ativo['codigo']));
    }

    /** O item é da nota recebida (T014) ou da emitida (T008). */
    private static function ativos(Arquivo $arquivo, string $parcelas, bool $travar = false): array
    {
        $daNota = static fn (string $item, string $nota): string => "IF(T013_Id IS NOT NULL, $item, $nota)";
        return $arquivo->ler(
            'SELECT T316_Id AS id, T316_Numero_Parcelas_Apropriacao AS parcelas, T316_Data_Inicio_Apropriacao_Credito AS inicio, T316_Data_Fim_Apropriacao_Credito AS fim, T316_Codigo_Produto_CIAP AS bem, T316_Descricao_Utilizacao_Bem AS utilizacao, ' . self::PARCELA . ' AS parcela_atual,'
            . " CURDATE() AS hoje, DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m') AS mes_anterior, " . $daNota('T014_Valor_ICMS', 'T008_Valor_ICMS') . ' AS valor, ' . $daNota('T014_Quantidade', 'T008_Quantidade') . ' AS quantidade,'
            . ' ' . $daNota('T013_D024_Id', 'T007_D024_Id') . ' AS participante, ' . $daNota('T013_Serie', 'T007_Serie') . ' AS serie, ' . $daNota('T013_Numero_Nota_Fiscal', 'T007_Numero_Nota_Fiscal') . ' AS numero,'
            . ' ' . $daNota('T013_Chave_Acesso_Nfe', 'T007_Chave_Acesso_Nfe') . ' AS chave, ' . $daNota('T013_Data_Emissao', 'T007_Data_Emissao') . ' AS emissao,'
            . ' D001_Id AS produto, D001_Codigo_Produto AS codigo, D001_Descricao_Produto AS descricao, D037_Unidade AS unidade,'
            . ' D014_Id AS conta_id, D014_Codigo_Plano_Conta_Fiscal AS conta, D014_SubConta AS conta_nome, D014_Data_Inclusao AS conta_data, D073_Id AS centro_id, D073_Nome AS centro'
            . " FROM T316 LEFT JOIN T014 ON T014_Id = T316_T014_Id LEFT JOIN T013 ON T013_Id = T014_T013_Id AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S' AND T013_Numero_Protocolo_Nfe > 0 AND T013_Flag_Estoque_Finalizado = 'S'"
            . " LEFT JOIN T008 ON T008_Id = T316_T008_Id LEFT JOIN T007 ON T007_Id = T008_T007_Id AND T007_C004_Id = ? AND T007_Flag_Cancelada != 'S' AND T007_Numero_Protocolo_Nfe > 0"
            . ' LEFT JOIN D009 ON D009_Id = ' . $daNota('T014_D009_Id', 'T008_D009_Id') . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D037 ON D037_Id = D001_D037_Id'
            . ' LEFT JOIN D006 ON D006_Id = ' . $daNota('T014_D006_Id', 'T008_D006_Id') . ' LEFT JOIN D014 ON D014_Id = D006_D014_Id LEFT JOIN D073 ON D073_Id = D006_D073_Id'
            . " WHERE T316_Flag_Ativo_Baixado = 'N' AND T316_Numero_Parcelas_Apropriacao > 0 AND T316_Data_Inicio_Apropriacao_Credito > '0000-00-00' AND (T013_Id IS NOT NULL OR T007_Id IS NOT NULL) AND $parcelas"
            . ' ORDER BY T013_Id IS NULL, T316_Id' . ($travar ? ' FOR UPDATE' : ''),
            array($arquivo->empresa, $arquivo->empresa),
        );
    }
}
