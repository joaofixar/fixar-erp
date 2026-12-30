<?php

namespace Fx\Dominio\Financeiro;

use Fx\Framework\Banco\Conexao;

/**
 * Os títulos a pagar (T015) que a nota emitida gera, na transação de quem chama: os das parcelas, quando o CFOP
 * gera contas a pagar (VEN003.php:9903-9970), e o do ST da guia GNRE (VEN003.php:9982-10040 e VEN012.php:3037-3088).
 */
final class TitulosAPagarDaNota
{
    private const FALHA = 'Não foi possível gravar os títulos a pagar da nota.';

    /**
     * Um título por parcela (T118), no vencimento que a pessoa viu nela. O portador da parcela é de recebimento
     * (D027) e não serve ao título, que nasce sem portador, como no Hardness.
     *
     * @param array<string, mixed> $n a nota: T007_Id, Numero, C004_Id, D024_Id, D021_Id, D014_Id, D032_Id, D073_Id,
     *   Nome_Cliente, Base_Comissao (produtos + mão de obra), Valor_Total e Comissao (percentual)
     * @return string|null null quando gravou
     */
    public static function dasParcelas(Conexao $banco, array $n): ?string
    {
        // A parcela antiga pode não ter vencimento: emissão + prazo (VEN003.php:9908).
        $preenchido = $banco->executar(
            'UPDATE T118 JOIN T007 ON T007_Id = T118_T007_Id SET T118_Data_Vencimento = DATE_ADD(T007_Data_Emissao, INTERVAL IFNULL(T118_Prazos_Dias, 0) DAY)'
            . " WHERE T118_T007_Id = ? AND IFNULL(T118_Data_Vencimento, '0000-00-00') = '0000-00-00'",
            array((string) $n['T007_Id'])
        );
        $parcelas = $preenchido === false ? false : $banco->consultar(
            'SELECT T118_Numero_Parcela AS NumeroAPagar, T118_Data_Vencimento, T118_Valor_Parcela FROM T118 WHERE T118_T007_Id = ? AND T118_Valor_Parcela > 0 ORDER BY T118_Numero_Parcela',
            array((string) $n['T007_Id'])
        );
        if ($parcelas === false) {
            return self::FALHA;
        }
        $total = (float) $n['Valor_Total'];
        foreach ($parcelas as $p) {
            $valor = (float) $p['T118_Valor_Parcela'];
            $gravou = $banco->executar(
                'INSERT INTO T015 (T015_D024_Id, T015_D021_Id, T015_T007_Id, T015_C004_Id, T015_D014_Id, T015_D032_Id, T015_D073_Id, T015_Nome_Cliente,'
                . ' T015_Numero_Duplicata, T015_Numero_Documento, T015_Data_Emissao, T015_Data_Vencimento, T015_Data_Pagamento, T015_Valor_Duplicata, T015_Valor_Total,'
                . ' T015_Valor_Base_Comissao, T015_Percentual_Comissao, T015_Data_Lancamento, T015_Hora_Lancamento, T015_Numero_Parcela, T015_Codigo_Barras)'
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, '0000-00-00', ?, ?, ?, ?, CURDATE(), CURTIME(), ?, '')",
                array(
                    (string) $n['D024_Id'], self::id($n['D021_Id']), (string) $n['T007_Id'], (string) $n['C004_Id'], self::id($n['D014_Id']), self::id($n['D032_Id']),
                    self::id($n['D073_Id']), (string) $n['Nome_Cliente'], $n['Numero'] . TitulosDaNota::letra((int) $p['NumeroAPagar']), (string) $n['Numero'],
                    (string) $p['T118_Data_Vencimento'], self::n($valor), self::n($valor), self::n($total > 0 ? $valor * (float) $n['Base_Comissao'] / $total : 0),
                    self::n((float) $n['Comissao']), (string) (int) $p['NumeroAPagar'],
                )
            );
            if ($gravou === false) {
                return self::FALHA;
            }
        }
        return null;
    }

    /** As chaves da C031 que o título do ST lê. */
    public const CHAVES_DO_ST = array('gerarStContasPagar', 'contaSTContasPagar', 'grupoSTContasPagar', 'portadorSTContasPagar', 'centroCustoSTContasPagar', 'prazoDiasVencimentoGnreST');

    /**
     * O título único da guia, se a empresa o quer e a nota tem ST. Vence em hoje + o prazo da opção.
     *
     * @param array<string, string> $c031
     * @param array<string, mixed> $n a nota: T007_Id, Numero, C004_Id, D024_Id, Nome_Cliente, Data_Emissao e ST
     * @return string|null null quando gravou, ou não havia o que gravar
     */
    public static function doSt(Conexao $banco, array $c031, array $n): ?string
    {
        if (($c031['gerarStContasPagar'] ?? '') !== 'S' || (float) $n['ST'] <= 0) {
            return null;
        }
        if ((int) ($c031['contaSTContasPagar'] ?? 0) <= 0 || (int) ($c031['centroCustoSTContasPagar'] ?? 0) <= 0) {
            return 'A nota gera o ST em contas a pagar, e as opções da empresa estão sem a conta ou o centro de custo dele. Complete em Opções, Vendas, Nota fiscal: GNRE-ST.';
        }
        $valor = self::n((float) $n['ST']);
        return $banco->executar(
            'INSERT INTO T015 (T015_D024_Id, T015_T007_Id, T015_C004_Id, T015_D014_Id, T015_D032_Id, T015_D031_Id, T015_D073_Id, T015_Nome_Cliente, T015_Numero_Duplicata,'
            . ' T015_Numero_Documento, T015_Data_Emissao, T015_Data_Vencimento, T015_Data_Pagamento, T015_Valor_Duplicata, T015_Valor_Total, T015_Data_Lancamento, T015_Hora_Lancamento, T015_Codigo_Barras)'
            . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL ? DAY), '0000-00-00', ?, ?, CURDATE(), CURTIME(), '')",
            array(
                (string) $n['D024_Id'], (string) $n['T007_Id'], (string) $n['C004_Id'], self::id($c031['contaSTContasPagar']), self::id($c031['grupoSTContasPagar'] ?? 0),
                self::id($c031['portadorSTContasPagar'] ?? 0), self::id($c031['centroCustoSTContasPagar']), (string) $n['Nome_Cliente'], (string) $n['Numero'], (string) $n['Numero'],
                (string) $n['Data_Emissao'] ?: null, self::id($c031['prazoDiasVencimentoGnreST'] ?? 0), $valor, $valor,
            )
        ) === false ? self::FALHA : null;
    }

    private static function n(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }

    private static function id(mixed $valor): string
    {
        return (string) max(0, (int) $valor);
    }
}
