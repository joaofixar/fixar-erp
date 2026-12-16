<?php

namespace Fx\Prog\Fin\Pagar;

use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Painel;
use Fx\Prog\Fin\Receber\Titulos as Receber;

/**
 * O título a pagar (T015) como o financeiro novo o lê: o espelho do Receber\Titulos. Os totais são
 * da base (T015_Trigger_Gravar_Totais_*, T015_Baixar_Titulo): Total = Duplicata + Juros − Desconto
 * e Saldo = Total − Pago. Pago é a data de pagamento preenchida, que a rotina só põe com saldo zero.
 * Com a C031 contasPagarUnificado o Contas a Pagar mostra as contas de todas as empresas
 * (fin002/grid.php:72).
 */
final class Titulos
{
    public const ABERTO = "(T015_Data_Pagamento IS NULL OR T015_Data_Pagamento = '0000-00-00')";
    public const PAGO = "(T015_Data_Pagamento IS NOT NULL AND T015_Data_Pagamento <> '0000-00-00')";
    public const SALDO = 'IF(' . self::ABERTO . ', IFNULL(T015_Valor_Saldo, 0), 0)';
    public const ATRASO = 'IF(' . self::ABERTO . ' AND T015_Data_Vencimento < CURDATE(), DATEDIFF(CURDATE(), T015_Data_Vencimento), NULL)';

    /** A situação, nas cores do fin002/grid.php:105-112 (reparcelado laranja, pago cinza). */
    public const SITUACAO = "CASE WHEN T015_T015_Id_Agrupado > 0 THEN 'Reparcelado'"
        . ' WHEN ' . self::PAGO . " THEN 'Pago'"
        . " WHEN T015_Data_Vencimento < CURDATE() THEN 'Vencido'"
        . " WHEN T015_Data_Vencimento = CURDATE() THEN 'Vence hoje'"
        . " WHEN IFNULL(T015_Valor_Pago, 0) > 0 THEN 'Parcial'"
        . " ELSE 'A vencer' END";

    /** O recorte da empresa: a da sessão, ou todas com a C031 contasPagarUnificado. */
    public static function daEmpresa(Contexto $contexto): string
    {
        return $contexto->configuracao('contasPagarUnificado') === 'S' ? '1 = 1' : 'T015_C004_Id = ' . $contexto->empresa;
    }

    public static function titulo(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T015_Id, T015_C004_Id, T015_Numero_Duplicata, T015_Numero_Parcela, T015_Total_Parcelas, T015_Numero_Documento,'
            . ' T015_Data_Emissao, T015_Data_Vencimento, T015_Data_Vencimento_Original,'
            . " NULLIF(T015_Data_Pagamento, '0000-00-00') AS T015_Data_Pagamento,"
            . ' T015_Valor_Duplicata, T015_Valor_Juros, T015_Valor_Desconto, T015_Valor_Total, T015_Valor_Pago,'
            . ' ' . self::SALDO . ' AS Saldo, ' . self::ATRASO . ' AS Atraso, ' . self::SITUACAO . ' AS Situacao,'
            . ' T015_T015_Id_Agrupado, T015_Observacao, T015_Numero_Nota_Fiscal, T015_Codigo_Barras, T015_T013_Id, T015_T007_Id,'
            . ' T015_D031_Id, T015_D014_Id, T015_D073_Id, T015_D024_Id, D024_Nome_Fantasia, D024_Nome_Empresa, D024_Cnpj, D031_Portador, D014_SubConta, D073_Nome, C004_Nome_Abreviado,'
            . ' (SELECT COUNT(*) FROM T019 WHERE T019_T015_Id = T015_Id) AS Lancamentos'
            . ' FROM T015 LEFT JOIN D024 ON D024_Id = T015_D024_Id LEFT JOIN D031 ON D031_Id = T015_D031_Id'
            . ' LEFT JOIN D014 ON D014_Id = T015_D014_Id LEFT JOIN D073 ON D073_Id = T015_D073_Id LEFT JOIN C004 ON C004_Id = T015_C004_Id'
            . ' WHERE T015_Id = ' . $id . ' AND ' . self::daEmpresa($contexto) . " AND IFNULL(T015_Flag_Cancelada, 'N') <> 'S'"
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** O título pronto para a janela livre, no mesmo formato do Contas a Receber. */
    public static function janela(Contexto $contexto, string $id): ?array
    {
        $t = self::titulo($contexto, $id);
        if ($t === null) {
            return null;
        }
        $texto = static fn (string $chave): string => trim((string) ($t[$chave] ?? ''));
        $parcela = (int) ($t['T015_Numero_Parcela'] ?? 0);
        $parcelas = (int) ($t['T015_Total_Parcelas'] ?? 0);
        $vencimento = Receber::data($texto('T015_Data_Vencimento'));
        $original = Receber::data($texto('T015_Data_Vencimento_Original'));
        $acrescimos = $contexto->banco?->consultar(
            'SELECT T033_Id, T033_Data_Lancamento, T033_Historico, T033_Valor, T033_Flag_Deb_Cred FROM T033 WHERE T033_T015_Id = ' . $id . ' ORDER BY T033_Data_Lancamento, T033_Id'
        );
        $lancamentos = $contexto->banco?->consultar(
            'SELECT T019_Id, T019_Data_Lancamento, T019_Referente, T019_Valor_Lancamento, T019_Obs_Estorno, D007_Nome_Banco, D031_Portador'
            . ' FROM T019 LEFT JOIN D007 ON D007_Id = T019_D007_Id LEFT JOIN D031 ON D031_Id = T019_D031_Id'
            . " WHERE T019_T015_Id = " . $id . " AND IFNULL(T019_Flag_Excluido, 'N') <> 'S' ORDER BY T019_Data_Lancamento, T019_Id"
        );
        // No pagar o pagamento é negativo em T019 e o estorno, positivo (FIN002.php:291 e :198):
        // o sinal vira para o sentido do título (baixa positiva).
        $normais = array_map(static fn (array $l): array => array(
            'data' => trim((string) ($l['T019_Data_Lancamento'] ?? '')),
            'banco' => trim((string) ($l['D007_Nome_Banco'] ?? '')),
            'portador' => trim((string) ($l['D031_Portador'] ?? '')),
            'motivo' => trim((string) ($l['T019_Obs_Estorno'] ?? '')),
            'valor' => -(float) ($l['T019_Valor_Lancamento'] ?? 0),
        ), is_array($lancamentos) ? $lancamentos : array());
        return array(
            'tipo' => 'pagar',
            'id' => (string) $t['T015_Id'],
            'duplicata' => $texto('T015_Numero_Duplicata'),
            'situacao' => $texto('Situacao'),
            'cliente' => $texto('D024_Nome_Fantasia') !== '' ? $texto('D024_Nome_Fantasia') : $texto('D024_Nome_Empresa'),
            'razao' => $texto('D024_Nome_Empresa'),
            'cnpj' => $texto('D024_Cnpj'),
            'parcela' => $parcela > 0 ? ($parcelas > 0 ? $parcela . ' de ' . $parcelas : (string) $parcela) : '',
            'emissao' => Receber::data($texto('T015_Data_Emissao')),
            'vencimento' => $vencimento,
            'vencimentoOriginal' => $original !== $vencimento ? $original : '',
            'recebimento' => Receber::data($texto('T015_Data_Pagamento')),
            'atraso' => $texto('Atraso') !== '' ? $texto('Atraso') . ' dias' : '',
            'portador' => $texto('D031_Portador'),
            'conta' => $texto('D014_SubConta'),
            'vendedor' => $texto('D073_Nome'),
            'nossoNumero' => $texto('T015_Codigo_Barras'),
            'nota' => $texto('T015_Numero_Nota_Fiscal'),
            'pedido' => '',
            'empresa' => $contexto->configuracao('contasPagarUnificado') === 'S' ? $texto('C004_Nome_Abreviado') : '',
            'observacao' => $texto('T015_Observacao'),
            'valores' => array(
                'duplicata' => Receber::valor($t['T015_Valor_Duplicata'] ?? 0),
                'juros' => Receber::valor($t['T015_Valor_Juros'] ?? 0),
                'desconto' => Receber::valor($t['T015_Valor_Desconto'] ?? 0),
                'taxas' => '',
                'total' => Receber::valor($t['T015_Valor_Total'] ?? 0),
                'recebido' => Receber::valor($t['T015_Valor_Pago'] ?? 0),
                'saldo' => Receber::valor($t['Saldo'] ?? 0),
            ),
            'acrescimos' => array_map(static fn (array $a): array => array(
                'id' => (string) $a['T033_Id'],
                'data' => Receber::data(trim((string) ($a['T033_Data_Lancamento'] ?? ''))),
                'historico' => trim((string) ($a['T033_Historico'] ?? '')),
                'tipo' => ($a['T033_Flag_Deb_Cred'] ?? '') === 'C' ? 'Acréscimo' : 'Desconto',
                'valor' => Receber::valor($a['T033_Valor'] ?? 0),
            ), is_array($acrescimos) ? $acrescimos : array()),
            'movimentos' => Painel::movimentos(
                (float) ($t['T015_Valor_Duplicata'] ?? 0),
                $texto('T015_Data_Emissao'),
                $texto('T015_Numero_Nota_Fiscal') !== '' ? 'Lançamento · NF ' . $texto('T015_Numero_Nota_Fiscal') : 'Lançamento do título',
                array_map(static fn (array $a): array => array(
                    'data' => trim((string) ($a['T033_Data_Lancamento'] ?? '')),
                    'historico' => trim((string) ($a['T033_Historico'] ?? '')),
                    'acrescimo' => ($a['T033_Flag_Deb_Cred'] ?? '') === 'C',
                    'valor' => (float) ($a['T033_Valor'] ?? 0),
                ), is_array($acrescimos) ? $acrescimos : array()),
                $normais,
                'Pago',
                (float) ($t['Saldo'] ?? 0),
            ),
            'percentual' => Painel::percentual((float) ($t['T015_Valor_Pago'] ?? 0), (float) ($t['T015_Valor_Total'] ?? 0)),
            'contaCorrente' => Painel::contaCorrente(array(
                'duplicata' => (float) ($t['T015_Valor_Duplicata'] ?? 0),
                'juros' => (float) ($t['T015_Valor_Juros'] ?? 0),
                'desconto' => (float) ($t['T015_Valor_Desconto'] ?? 0),
                'taxas' => null,
                'total' => (float) ($t['T015_Valor_Total'] ?? 0),
                'baixado' => (float) ($t['T015_Valor_Pago'] ?? 0),
                'saldo' => (float) ($t['Saldo'] ?? 0),
            ), $normais, 'Pago'),
            'eventos' => Painel::eventos(
                $normais,
                'Pago',
                substr($texto('T015_Data_Emissao'), 0, 10),
                substr($texto('T015_Data_Vencimento'), 0, 10),
                $texto('Atraso') !== '',
                $texto('T015_Numero_Nota_Fiscal') !== '' ? 'Título lançado da NF ' . $texto('T015_Numero_Nota_Fiscal') : 'Título lançado',
            ),
            'resumo' => Painel::resumo($contexto, 'pagar', $texto('T015_D024_Id')),
        );
    }
}
