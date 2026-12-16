<?php

namespace Fx\Dominio\Financeiro;

use Fx\Dominio\Financeiro\Cobranca\GeracaoDoBoleto;
use Fx\Framework\Banco\Conexao;

/**
 * Os títulos a receber que a nota de venda gera, das parcelas do pedido (T090): o trecho
 * "GERAR CONTAS A PAGAR OU A RECEBER" do VEN012::gerarNotaFiscal (VEN012.php:5935-6420), só o lado
 * a receber (CFOP com D006_Flag_Gera_Contas = 'R'). Roda dentro da transação da nota.
 *
 * Por parcela: o vencimento (hoje + prazo, ou a data fixa quando o primeiro vencimento é por data; no
 * fim de semana pula para segunda se a C031 gerarVencTituloReceberFinalSemana for N), a duplicata
 * (número da nota + letra da parcela), a comissão proporcional, o título (T002), o desconto de
 * tabela do cliente (T020) e a baixa automática do portador (T019 + T002_Baixar_Titulo).
 *
 * O portador que emite boleto (D027_Flag_Boleto = 'S', com conta) gera o boleto da parcela na hora,
 * pelo boleto nativo (Cobranca\GeracaoDoBoleto, ADR 0065), como o VEN012 fazia.
 */
final class TitulosDaNota
{
    /** A letra da parcela na duplicata (A..Z, AA..AV), como o legado. */
    public static function letra(int $parcela): string
    {
        if ($parcela < 1 || $parcela > 48) {
            return '';
        }
        return $parcela <= 26 ? chr(64 + $parcela) : 'A' . chr(64 + $parcela - 26);
    }

    /** O vencimento do título: a data da parcela (primeiro vencimento por data) ou hoje + prazo, com o fim de semana. */
    public static function vencimento(string $hoje, int $prazo, ?string $data, bool $pulaFimDeSemana): array
    {
        if ($data !== null) {
            return array('data' => $data, 'prazo' => $prazo);
        }
        $dia = new \DateTimeImmutable($hoje . ' +' . $prazo . ' days');
        if ($pulaFimDeSemana) {
            $semana = (int) $dia->format('N');
            if ($semana === 6) {
                return array('data' => $dia->modify('+2 days')->format('Y-m-d'), 'prazo' => $prazo + 2);
            }
            if ($semana === 7) {
                return array('data' => $dia->modify('+1 day')->format('Y-m-d'), 'prazo' => $prazo + 1);
            }
        }
        return array('data' => $dia->format('Y-m-d'), 'prazo' => $prazo);
    }

    /**
     * @param array<string, mixed> $n a nota: T007_Id, Numero, C004_Id, D024_Id (cliente das contas), D021_Id,
     *   D014_Id, D032_Id, D062_Id, Nome_Cliente, Protestar, Desconto_Tabela, Pgto_Data (S quando o primeiro
     *   vencimento é por data), Base_Comissao (produtos + mão de obra), Valor_Total, e os percentuais
     *   Comissao, Comissao_Representante, Comissao_Externo, Comissao_Usuario
     * @return string|null null quando gravou
     */
    public static function gerar(Conexao $banco, string $pedido, array $n, bool $pulaFimDeSemana): ?string
    {
        $parcelas = $banco->consultar(
            'SELECT T090_Id, T090_Numero_Parcela, T090_Data_Vencimento, T090_Prazos_Dias, T090_Valor_Parcela, T090_D027_Id,'
            . ' D027_Flag_Baixa_Automatica, D027_Flag_Boleto, D027_D007_Id, D027_Baixa_Automatica_Dias, D027_Portador, D007_Numero_Agencia, D007_Numero_Conta,'
            . ' T090_Numero_Cheque, T090_Banco_Cheque, T090_Agencia_Cheque, T090_Conta_Corrente_Cheque, T090_Nome_Cheque, T090_Data_Cheque,'
            . ' T090_Cidade_Cheque, CURDATE() AS Hoje'
            . ' FROM T090 LEFT JOIN D027 ON D027_Id = T090_D027_Id LEFT JOIN D007 ON D007_Id = D027_D007_Id'
            . ' WHERE T090_T005_Id = ? AND T090_Valor_Parcela > 0 ORDER BY T090_Numero_Parcela',
            array($pedido)
        );
        if ($parcelas === false) {
            return 'Não foi possível ler as parcelas do pedido.';
        }
        $total = (float) $n['Valor_Total'];
        foreach ($parcelas as $p) {
            $numeroParcela = (int) $p['T090_Numero_Parcela'];
            $valor = (float) $p['T090_Valor_Parcela'];
            $prazo = (int) $p['T090_Prazos_Dias'];
            $venc = self::vencimento((string) $p['Hoje'], $prazo, $n['Pgto_Data'] === 'S' ? (string) $p['T090_Data_Vencimento'] : null, $pulaFimDeSemana);
            if ($n['Pgto_Data'] !== 'S' && $banco->executar('UPDATE T090 SET T090_Data_Vencimento = ?, T090_Prazos_Dias = ? WHERE T090_Id = ?',
                array($venc['data'], (string) $venc['prazo'], (string) $p['T090_Id'])) === false) {
                return 'Não foi possível gravar o vencimento da parcela ' . $numeroParcela . '.';
            }
            $base = $total > 0 ? round($valor * (float) $n['Base_Comissao'] / $total, 2) : 0.0;
            $comissao = static fn (string $chave): string => self::n(round($base * (float) $n[$chave] / 100, 2));
            $titulo = $banco->executar(
                'INSERT INTO T002 (T002_D024_Id, T002_D021_Id, T002_D027_Id, T002_T007_Id, T002_D014_Id, T002_D032_Id, T002_C004_Id, T002_D062_Id,'
                . ' T002_Nome_Cliente, T002_Numero_Duplicata, T002_Numero_Documento, T002_Data_Emissao, T002_Data_Vencimento,'
                . ' T002_Data_Vencimento_Original, T002_Data_Recebimento, T002_Valor_Duplicata, T002_Valor_Juros, T002_Valor_Desconto,'
                . ' T002_Flag_Enviar_Banco_Protestar, T002_Valor_Total, T002_Valor_Base_Comissao, T002_Percentual_Comissao, T002_Valor_Comissao,'
                . ' T002_Percentual_Comissao_Representante, T002_Valor_Comissao_Representante, T002_Percentual_Comissao_Externo,'
                . ' T002_Valor_Total_Comissao_Externo, T002_Percentual_Comissao_Usuario, T002_Valor_Total_Comissao_Usuario,'
                . ' T002_Data_Lancamento, T002_Hora_Lancamento, T002_Numero_Parcela, T002_Numero_Cheque, T002_Banco_Cheque, T002_Agencia_Cheque,'
                . ' T002_Conta_Corrente_Cheque, T002_Nome_Cheque, T002_Data_Cheque, T002_Valor_Original, T002_Total_Parcelas, T002_Cidade_Cheque, T002_Observacao_Reparcelamento)'
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, '0000-00-00', ?, 0, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,"
                . " CURDATE(), CURTIME(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '')",
                array(
                    (string) $n['D024_Id'], self::id($n['D021_Id']), self::id($p['T090_D027_Id']), (string) $n['T007_Id'], self::id($n['D014_Id']),
                    self::id($n['D032_Id']), (string) $n['C004_Id'], self::id($n['D062_Id']), (string) $n['Nome_Cliente'],
                    $n['Numero'] . self::letra($numeroParcela), (string) $n['Numero'], $venc['data'], $venc['data'], self::n($valor),
                    (string) ($n['Protestar'] ?? ''), self::n($valor), self::n($base),
                    self::n((float) $n['Comissao']), $comissao('Comissao'),
                    self::n((float) $n['Comissao_Representante']), $comissao('Comissao_Representante'),
                    self::n((float) $n['Comissao_Externo']), $comissao('Comissao_Externo'),
                    self::n((float) $n['Comissao_Usuario']), $comissao('Comissao_Usuario'),
                    (string) $numeroParcela, (string) ($p['T090_Numero_Cheque'] ?? ''), (string) ($p['T090_Banco_Cheque'] ?? ''),
                    (string) ($p['T090_Agencia_Cheque'] ?? ''), (string) ($p['T090_Conta_Corrente_Cheque'] ?? ''), (string) ($p['T090_Nome_Cheque'] ?? ''),
                    self::data($p['T090_Data_Cheque'] ?? null), self::n($valor), (string) count($parcelas), (string) ($p['T090_Cidade_Cheque'] ?? ''),
                )
            );
            if ($titulo === false || $titulo === '0') {
                return 'Não foi possível gravar o título da parcela ' . $numeroParcela . '.';
            }
            $desconto = (float) ($n['Desconto_Tabela'] ?? 0);
            if ($desconto > 0) {
                $passos = array(
                    array("INSERT INTO T020 (T020_Historico, T020_Valor, T020_Flag_Deb_Cred, T020_Data_Lancamento, T020_T002_Id, T020_C004_Id)"
                        . " VALUES ('Desconto tabela', ?, 'D', CURDATE(), ?, ?)", array(self::n($valor * $desconto / 100), $titulo, (string) $n['C004_Id'])),
                    array('CALL T002_Gravar_Totalizacao(?)', array($titulo)),
                );
                foreach ($passos as [$sql, $valores]) {
                    if ($banco->executar($sql, $valores) === false) {
                        return 'Não foi possível gravar o desconto de tabela da parcela ' . $numeroParcela . '.';
                    }
                }
            }
            // VEN012.php:6232-6400: o portador que emite boleto gera o boleto da parcela na conta dele.
            if ((string) ($p['D027_Flag_Boleto'] ?? '') === 'S' && (int) ($p['D027_D007_Id'] ?? 0) > 0 && (string) ($p['D027_Flag_Baixa_Automatica'] ?? '') !== 'S') {
                $boleto = GeracaoDoBoleto::gerarNaTransacao($banco, (int) $n['C004_Id'], (string) $p['D027_D007_Id'], $titulo);
                if (!ctype_digit($boleto)) {
                    return 'Boleto da parcela ' . $numeroParcela . ': ' . $boleto;
                }
            }
            if ((string) ($p['D027_Flag_Baixa_Automatica'] ?? '') === 'S' && (int) ($p['D027_D007_Id'] ?? 0) > 0) {
                $dias = (int) ($p['D027_Baixa_Automatica_Dias'] ?? 0);
                $data = (new \DateTimeImmutable((string) $p['Hoje'] . ' +' . max(0, $dias) . ' days'))->format('Y-m-d');
                $passos = array(
                    array('INSERT INTO T019 (T019_T002_Id, T019_T007_Id, T019_D007_Id, T019_C004_Id, T019_D024_Id, T019_D027_Id, T019_Complemento,'
                        . ' T019_Numero_Agencia, T019_Numero_Conta, T019_Data_Lancamento, T019_Referente, T019_Valor_Lancamento)'
                        . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        array($titulo, (string) $n['T007_Id'], (string) $p['D027_D007_Id'], (string) $n['C004_Id'], (string) $n['D024_Id'],
                            (string) $p['T090_D027_Id'], (string) $n['Nome_Cliente'], (string) ($p['D007_Numero_Agencia'] ?? ''),
                            (string) ($p['D007_Numero_Conta'] ?? ''), $data, 'BAIXA AUTOMATICA - ' . (string) ($p['D027_Portador'] ?? ''), self::n($valor))),
                    array('CALL T002_Baixar_Titulo(?, ?)', array($titulo, $data)),
                );
                foreach ($passos as [$sql, $valores]) {
                    if ($banco->executar($sql, $valores) === false) {
                        return 'Não foi possível fazer a baixa automática da parcela ' . $numeroParcela . '.';
                    }
                }
            }
        }
        // O legado zera o total no fim: o gatilho da T002 refaz total e saldo das partes.
        if ($banco->executar('UPDATE T002 SET T002_Valor_Total = 0 WHERE T002_T007_Id = ?', array((string) $n['T007_Id'])) === false) {
            return 'Não foi possível totalizar os títulos da nota.';
        }
        return null;
    }

    private static function n(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }

    /** Chave vazia vai como 0, como o legado gravava. */
    private static function id(mixed $valor): string
    {
        return (string) max(0, (int) $valor);
    }

    private static function data(mixed $valor): ?string
    {
        $texto = (string) $valor;
        return preg_match('/^\d{4}-\d{2}-\d{2}/', $texto) === 1 ? substr($texto, 0, 10) : null;
    }
}
