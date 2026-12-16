<?php

namespace Fx\Prog\Fin\Receber;

use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Carteira;

/**
 * O título a receber (T002) como o financeiro novo o lê. Os totais são da base: os triggers da
 * T002 (scripts/sql/T002_Trigger_Gravar_Totais_*.sql) fazem Total = Duplicata + Juros − Desconto
 * − Taxas e Saldo = Total − Recebido. Recebido é a data de recebimento preenchida, que a
 * T002_Baixar_Titulo só põe quando o saldo chega a zero.
 */
final class Titulos
{
    public const ABERTO = "(T002_Data_Recebimento IS NULL OR T002_Data_Recebimento = '0000-00-00')";
    public const RECEBIDO = "(T002_Data_Recebimento IS NOT NULL AND T002_Data_Recebimento <> '0000-00-00')";

    /** O saldo do aberto; o recebido não deve nada (grid.php:340, a coluna Atrasado). */
    public const SALDO = 'IF(' . self::ABERTO . ', IFNULL(T002_Valor_Saldo, 0), 0)';

    /** Dias de atraso do aberto vencido; vazio no resto. */
    public const ATRASO = 'IF(' . self::ABERTO . ' AND T002_Data_Vencimento < CURDATE(), DATEDIFF(CURDATE(), T002_Data_Vencimento), NULL)';

    /** A situação, na ordem de precedência das cores do legado (fin001/grid.php:375-386). */
    public const SITUACAO = "CASE WHEN T002_T002_Id_Agrupado > 0 THEN 'Reparcelado'"
        . ' WHEN ' . self::RECEBIDO . " THEN 'Recebido'"
        . " WHEN T002_Flag_Status = '2' THEN 'Perdido'"
        . " WHEN T002_Flag_Status = '3' THEN 'Cobrança'"
        . " WHEN T002_Data_Vencimento < CURDATE() THEN 'Vencido'"
        . " WHEN IFNULL(T002_Valor_Recebido, 0) > 0 THEN 'Parcial'"
        . " ELSE 'A vencer' END";

    /** O título da empresa da sessão, cancelado fora; null se não for dela. */
    public static function titulo(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T002_Id, T002_Numero_Duplicata, T002_Numero_Parcela, T002_Total_Parcelas, T002_Numero_Documento,'
            . ' T002_Data_Emissao, T002_Data_Vencimento, T002_Data_Vencimento_Original,'
            . " NULLIF(T002_Data_Recebimento, '0000-00-00') AS T002_Data_Recebimento, NULLIF(T002_Data_Baixa, '0000-00-00') AS T002_Data_Baixa,"
            . ' T002_Valor_Duplicata, T002_Valor_Juros, T002_Valor_Desconto, T002_Valor_Taxas, T002_Valor_Total,'
            . ' T002_Valor_Recebido, ' . self::SALDO . ' AS Saldo, ' . self::ATRASO . ' AS Atraso, ' . self::SITUACAO . ' AS Situacao,'
            . ' T002_Flag_Status, T002_T002_Id_Agrupado, T002_D027_Id, T002_D014_Id, T002_Observacao, T002_Observacao_Cobranca, T002_Numero_Nota_Fiscal,'
            . ' T002_T007_Id, T007_T005_Id, T007_Numero_Nota_Fiscal, T002_D024_Id, D024_Nome_Fantasia, D024_Nome_Empresa, D024_Cnpj,'
            . ' D027_Portador, D014_SubConta, Vendedor.C007_Primeiro_Nome AS Vendedor, T117_Nosso_Numero,'
            . ' (SELECT COUNT(*) FROM T019 WHERE T019_T002_Id = T002_Id) AS Lancamentos'
            . ' FROM T002 LEFT JOIN D024 ON D024_Id = T002_D024_Id LEFT JOIN D027 ON D027_Id = T002_D027_Id'
            . ' LEFT JOIN D014 ON D014_Id = T002_D014_Id LEFT JOIN T117 ON T117_Id = T002_T117_Id'
            . ' LEFT JOIN T007 ON T007_Id = T002_T007_Id LEFT JOIN C007 AS Vendedor ON Vendedor.C007_Id = T007_C007_Id_Vendedor_Interno'
            . ' WHERE T002_Id = ' . $id . ' AND T002_C004_Id = ' . $contexto->empresa . " AND IFNULL(T002_Flag_Cancelada, 'N') <> 'S'"
            // O vendedor de fato só abre título de cliente da carteira (Ven\Crm\Carteira).
            . (($carteira = Carteira::filtro($contexto, 'T002_D024_Id')) !== null ? ' AND ' . $carteira : '')
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /** Os acréscimos (C) e descontos (D) do título, da T020. */
    public static function acrescimos(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT T020_Id, T020_Data_Lancamento, T020_Historico, T020_Valor, T020_Flag_Deb_Cred'
            . ' FROM T020 WHERE T020_T002_Id = ' . $id . ' ORDER BY T020_Data_Lancamento, T020_Id'
        );
        return is_array($linhas) ? $linhas : array();
    }

    /**
     * Os lançamentos de caixa e banco do título (T019): baixas positivas, estornos negativos
     * (FIN001.php:28 baixar e :880 estornar). O excluído fica de fora, como na T002_Baixar_Titulo.
     */
    public static function lancamentos(Contexto $contexto, string $id): array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT T019_Id, T019_Data_Lancamento, T019_Referente, T019_Valor_Lancamento, T019_Obs_Estorno,'
            . ' D007_Nome_Banco, D027_Portador'
            . ' FROM T019 LEFT JOIN D007 ON D007_Id = T019_D007_Id LEFT JOIN D027 ON D027_Id = T019_D027_Id'
            . " WHERE T019_T002_Id = " . $id . " AND IFNULL(T019_Flag_Excluido, 'N') <> 'S'"
            . ' ORDER BY T019_Data_Lancamento, T019_Id'
        );
        return is_array($linhas) ? $linhas : array();
    }

    /**
     * O título pronto para a janela livre: textos já no formato da tela (1.234,56 e dd/mm/aaaa).
     * null se o título não é da empresa.
     */
    public static function janela(Contexto $contexto, string $id): ?array
    {
        $t = self::titulo($contexto, $id);
        if ($t === null) {
            return null;
        }
        $texto = static fn (string $chave): string => trim((string) ($t[$chave] ?? ''));
        $parcela = (int) ($t['T002_Numero_Parcela'] ?? 0);
        $parcelas = (int) ($t['T002_Total_Parcelas'] ?? 0);
        $vencimento = self::data($texto('T002_Data_Vencimento'));
        $original = self::data($texto('T002_Data_Vencimento_Original'));
        $pedido = $texto('T007_T005_Id');
        $nota = $texto('T007_Numero_Nota_Fiscal') !== '' ? $texto('T007_Numero_Nota_Fiscal') : $texto('T002_Numero_Nota_Fiscal');
        // Baixa positiva e estorno negativo, como na T019 do receber (FIN001.php:28 e :880).
        $lancamentos = array_map(static fn (array $l): array => array(
            'data' => trim((string) ($l['T019_Data_Lancamento'] ?? '')),
            'banco' => trim((string) ($l['D007_Nome_Banco'] ?? '')),
            'portador' => trim((string) ($l['D027_Portador'] ?? '')),
            'motivo' => trim((string) ($l['T019_Obs_Estorno'] ?? '')),
            'valor' => (float) ($l['T019_Valor_Lancamento'] ?? 0),
        ), self::lancamentos($contexto, $id));
        $acrescimos = self::acrescimos($contexto, $id);
        return array(
            'tipo' => 'receber',
            'id' => (string) $t['T002_Id'],
            'duplicata' => $texto('T002_Numero_Duplicata'),
            'situacao' => $texto('Situacao'),
            'cliente' => $texto('D024_Nome_Fantasia') !== '' ? $texto('D024_Nome_Fantasia') : $texto('D024_Nome_Empresa'),
            'razao' => $texto('D024_Nome_Empresa'),
            'cnpj' => $texto('D024_Cnpj'),
            'parcela' => $parcela > 0 ? ($parcelas > 0 ? $parcela . ' de ' . $parcelas : (string) $parcela) : '',
            'emissao' => self::data($texto('T002_Data_Emissao')),
            'vencimento' => $vencimento,
            'vencimentoOriginal' => $original !== $vencimento ? $original : '',
            'recebimento' => self::data($texto('T002_Data_Recebimento')),
            'atraso' => $texto('Atraso') !== '' ? $texto('Atraso') . ' dias' : '',
            'portador' => $texto('D027_Portador'),
            'conta' => $texto('D014_SubConta'),
            'vendedor' => $texto('Vendedor'),
            'nossoNumero' => $texto('T117_Nosso_Numero'),
            'nota' => $nota,
            'pedido' => ctype_digit($pedido) && $pedido !== '0' ? $pedido : '',
            'empresa' => '',
            'observacao' => trim($texto('T002_Observacao') . "\n" . $texto('T002_Observacao_Cobranca')),
            'valores' => array(
                'duplicata' => self::valor($t['T002_Valor_Duplicata'] ?? 0),
                'juros' => self::valor($t['T002_Valor_Juros'] ?? 0),
                'desconto' => self::valor($t['T002_Valor_Desconto'] ?? 0),
                'taxas' => self::valor($t['T002_Valor_Taxas'] ?? 0),
                'total' => self::valor($t['T002_Valor_Total'] ?? 0),
                'recebido' => self::valor($t['T002_Valor_Recebido'] ?? 0),
                'saldo' => self::valor($t['Saldo'] ?? 0),
            ),
            'acrescimos' => array_map(static fn (array $a): array => array(
                'id' => (string) $a['T020_Id'],
                'data' => self::data(trim((string) ($a['T020_Data_Lancamento'] ?? ''))),
                'historico' => trim((string) ($a['T020_Historico'] ?? '')),
                'tipo' => ($a['T020_Flag_Deb_Cred'] ?? '') === 'C' ? 'Acréscimo' : 'Desconto',
                'valor' => self::valor($a['T020_Valor'] ?? 0),
            ), $acrescimos),
            'movimentos' => Painel::movimentos(
                (float) ($t['T002_Valor_Duplicata'] ?? 0),
                $texto('T002_Data_Emissao'),
                $nota !== '' ? 'Emissão · NF ' . $nota : 'Emissão do título',
                array_map(static fn (array $a): array => array(
                    'data' => trim((string) ($a['T020_Data_Lancamento'] ?? '')),
                    'historico' => trim((string) ($a['T020_Historico'] ?? '')),
                    'acrescimo' => ($a['T020_Flag_Deb_Cred'] ?? '') === 'C',
                    'valor' => (float) ($a['T020_Valor'] ?? 0),
                ), $acrescimos),
                $lancamentos,
                'Recebido',
                (float) ($t['Saldo'] ?? 0),
            ),
            'percentual' => Painel::percentual((float) ($t['T002_Valor_Recebido'] ?? 0), (float) ($t['T002_Valor_Total'] ?? 0)),
            'contaCorrente' => Painel::contaCorrente(array(
                'duplicata' => (float) ($t['T002_Valor_Duplicata'] ?? 0),
                'juros' => (float) ($t['T002_Valor_Juros'] ?? 0),
                'desconto' => (float) ($t['T002_Valor_Desconto'] ?? 0),
                'taxas' => (float) ($t['T002_Valor_Taxas'] ?? 0),
                'total' => (float) ($t['T002_Valor_Total'] ?? 0),
                'baixado' => (float) ($t['T002_Valor_Recebido'] ?? 0),
                'saldo' => (float) ($t['Saldo'] ?? 0),
            ), $lancamentos, 'Recebido'),
            'eventos' => Painel::eventos(
                $lancamentos,
                'Recebido',
                substr($texto('T002_Data_Emissao'), 0, 10),
                substr($texto('T002_Data_Vencimento'), 0, 10),
                $texto('Atraso') !== '',
                $nota !== '' ? 'Título gerado pela NF ' . $nota : 'Título emitido',
            ),
            'resumo' => Painel::resumo($contexto, 'receber', $texto('T002_D024_Id')),
        );
    }

    /** 1234.5 vira "1.234,50". */
    public static function valor(mixed $valor): string
    {
        return number_format((float) $valor, 2, ',', '.');
    }

    /** "2026-12-14" vira "14/12/2026"; vazio e data zerada ficam vazios. */
    public static function data(string $data): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $data, $p) === 1 && $p[1] !== '0000' ? $p[3] . '/' . $p[2] . '/' . $p[1] : '';
    }
}
