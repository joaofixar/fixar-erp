<?php

namespace Fx\Prog\Fin\Caixa;

use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Titulos as Receber;

/**
 * A conta (D007) e o extrato dela (T019), como a grade fin003GridLancamentos
 * (fin003/grid.php:108). O saldo corrido sai da soma dos lançamentos, na ordem de data e id,
 * e não da T019_Saldo, que a trigger da base grava na ordem de inclusão (um lançamento com data
 * passada deixa a coluna fora de ordem até o "Atualizar saldos").
 */
final class Contas
{
    /** O extrato da janela mostra no máximo isto de linhas do período. */
    public const LIMITE = 1000;

    private const VALE = "IFNULL(T019_Flag_Excluido, 'N') <> 'S'";

    /** Quantos lançamentos valem na conta: sem nenhum, o Atualizar saldo zeraria o saldo guardado. */
    public static function lancamentos(Contexto $contexto, string $id): int
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT COUNT(*) AS Quantos FROM T019 WHERE T019_D007_Id = ' . $id . ' AND ' . self::VALE) : null;
        return (int) (is_array($linhas) ? ($linhas[0]['Quantos'] ?? 0) : 0);
    }

    public static function conta(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D007_Id, D007_Nome_Banco, D007_Numero_Agencia, D007_Numero_conta, D007_Valor_Saldo, D007_C004_Id FROM D007'
            . ' WHERE D007_Id = ' . $id . ' AND D007_C004_Id = ' . $contexto->empresa . " AND IFNULL(D007_Flag_Ativo, 'S') = 'S'"
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /**
     * A janela da conta: saldo, o extrato do período (o mais novo em cima, com o saldo depois de
     * cada lançamento) e as somas de entradas e saídas.
     */
    public static function janela(Contexto $contexto, string $id, string $de, string $ate): ?array
    {
        $conta = self::conta($contexto, $id);
        if ($conta === null) {
            return null;
        }
        $db = $contexto->banco;
        $de = self::dataOu($de, date('Y-m-d', strtotime('-30 days')));
        $ate = self::dataOu($ate, date('Y-m-d'));
        if ($de > $ate) {
            [$de, $ate] = array($ate, $de);
        }
        $anterior = $db?->consultar(
            'SELECT IFNULL(SUM(T019_Valor_Lancamento), 0) AS Saldo FROM T019 WHERE T019_D007_Id = ' . $id
            . ' AND ' . self::VALE . " AND T019_Data_Lancamento < '" . $de . "'"
        );
        $geral = $db?->consultar('SELECT IFNULL(SUM(T019_Valor_Lancamento), 0) AS Saldo, COUNT(*) AS Quantos FROM T019 WHERE T019_D007_Id = ' . $id . ' AND ' . self::VALE);
        $linhas = $db?->consultar(
            'SELECT T019_Id, T019_Data_Lancamento, T019_Referente, T019_Complemento, T019_Valor_Lancamento, T019_Observacao, T019_Conciliado,'
            . ' T019_T002_Id, T019_T015_Id, D014_SubConta, D024_Nome_Fantasia, IF(D027_Id > 0, D027_Portador, D031_Portador) AS Portador'
            . ' FROM T019 LEFT JOIN D014 ON D014_Id = T019_D014_Id LEFT JOIN D024 ON D024_Id = T019_D024_Id'
            . ' LEFT JOIN D027 ON D027_Id = T019_D027_Id LEFT JOIN D031 ON D031_Id = T019_D031_Id'
            . ' WHERE T019_D007_Id = ' . $id . ' AND ' . self::VALE
            . " AND T019_Data_Lancamento BETWEEN '" . $de . "' AND '" . $ate . "'"
            . ' ORDER BY T019_Data_Lancamento, T019_Id LIMIT ' . (self::LIMITE + 1)
        );
        $linhas = is_array($linhas) ? $linhas : array();
        $cortado = count($linhas) > self::LIMITE;
        $linhas = array_slice($linhas, 0, self::LIMITE);
        $saldo = round((float) ($anterior[0]['Saldo'] ?? 0), 2);
        $inicial = $saldo;
        $entradas = 0.0;
        $saidas = 0.0;
        $extrato = array();
        foreach ($linhas as $l) {
            $valor = round((float) ($l['T019_Valor_Lancamento'] ?? 0), 2);
            $saldo = round($saldo + $valor, 2);
            if ($valor >= 0) {
                $entradas += $valor;
            } else {
                $saidas += $valor;
            }
            $origem = match (true) {
                (int) ($l['T019_T002_Id'] ?? 0) > 0 => 'Receber ' . $l['T019_T002_Id'],
                (int) ($l['T019_T015_Id'] ?? 0) > 0 => 'Pagar ' . $l['T019_T015_Id'],
                default => '',
            };
            $extrato[] = array(
                'id' => (string) $l['T019_Id'],
                'data' => Receber::data(trim((string) ($l['T019_Data_Lancamento'] ?? ''))),
                'descricao' => trim((string) ($l['T019_Referente'] ?? '')),
                'complemento' => trim((string) ($l['T019_Complemento'] ?? '')),
                'conta' => trim((string) ($l['D014_SubConta'] ?? '')),
                'pessoa' => trim((string) ($l['D024_Nome_Fantasia'] ?? '')),
                'portador' => trim((string) ($l['Portador'] ?? '')),
                'origem' => $origem,
                'observacao' => trim((string) ($l['T019_Observacao'] ?? '')),
                'conciliado' => (string) ($l['T019_Conciliado'] ?? '') === '1',
                'valor' => Receber::valor($valor),
                'saldo' => Receber::valor($saldo),
            );
        }
        $guardado = round((float) ($conta['D007_Valor_Saldo'] ?? 0), 2);
        $calculado = round((float) ($geral[0]['Saldo'] ?? 0), 2);
        return array(
            'id' => (string) $conta['D007_Id'],
            'nome' => trim((string) $conta['D007_Nome_Banco']),
            'agencia' => trim((string) ($conta['D007_Numero_Agencia'] ?? '')),
            'numero' => trim((string) ($conta['D007_Numero_conta'] ?? '')),
            'saldo' => Receber::valor($guardado),
            // O saldo da D007 que a trigger mantém e a soma dos lançamentos não batem: "Atualizar saldo".
            // Sem nenhum lançamento não há de onde refazer o saldo: nada a avisar.
            'saldoDivergente' => (int) ($geral[0]['Quantos'] ?? 0) > 0 && abs($guardado - $calculado) >= 0.01 ? Receber::valor($calculado) : '',
            'de' => $de,
            'ate' => $ate,
            'saldoAnterior' => Receber::valor($inicial),
            'entradas' => Receber::valor($entradas),
            'saidas' => Receber::valor(abs($saidas)),
            'saldoFinal' => Receber::valor($saldo),
            'cortado' => $cortado,
            'extrato' => array_reverse($extrato),
        );
    }

    private static function dataOu(string $data, string $padrao): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) === 1 && checkdate((int) substr($data, 5, 2), (int) substr($data, 8, 2), (int) substr($data, 0, 4)) ? $data : $padrao;
    }
}
