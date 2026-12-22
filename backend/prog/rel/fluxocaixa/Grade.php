<?php

namespace Fx\Prog\Rel\Fluxocaixa;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Fin\Pagar\Titulos as Pagar;
use Fx\Prog\Fin\Receber\Titulos as Receber;

/**
 * Um dia por linha: a receber (títulos e pedidos em romaneio), a pagar, projeções, recebido, pago e
 * os três saldos corridos. O saldo de cada banco abre a lista e os saldos projetado e real.
 *
 * Diferente do legado (grid.php), de propósito:
 * - título cancelado e lançamento excluído não contam;
 * - o título com boleto entra pela data do boleto também no filtro (o legado filtra pelo vencimento
 *   e mostra o boleto, :785), e o boleto cancelado não vale;
 * - a projeção é comparada como data, não como texto, e o dia 31 cai no último dia do mês curto;
 * - o rodapé da Projeção (-) soma a coluna (o legado soma a do saldo real, :949).
 */
final class Grade implements Parte
{
    private const COLUNAS = array('Vencimento', 'Banco_Id', 'Banco', 'Saldo_Banco', 'Receber', 'Projecao_Entrada', 'Pagar', 'Projecao_Saida', 'Projecao_Saida_Real', 'Recebido', 'Pago');

    public function definicao(Contexto $contexto): Definicao
    {
        return self::com($contexto, array());
    }

    /** @param array<string, mixed> $filtro */
    private static function com(Contexto $contexto, array $filtro): Definicao
    {
        $periodo = $filtro['Periodo'] ?? '';
        $temPeriodo = Filtro::clausula('Vencimento', 'data', $periodo) !== '';
        $valor = array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => 2, 'colunaOrdenar' => false);
        $saldo = $valor + array('colunaTotal' => false);
        $corrido = static fn (string $soma): string => "SUM({$soma}) OVER (ORDER BY Vencimento, Banco_Id)";
        $entradas = 'SUM(Receber) + SUM(Projecao_Entrada) - SUM(Pagar)';
        $grade = Construtor::de('(' . implode(' UNION ALL ', self::fontes($contexto, $temPeriodo ? $periodo : '', $filtro)) . ') Fluxo')
            ->agrupar('Vencimento, Banco_Id')
            ->ordenar('Vencimento, Banco_Id')
            ->coluna("IFNULL(Vencimento, CONCAT('banco-', Banco_Id)) as Chave", 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('Vencimento', 'Vencimento', array('estreita' => true, 'colunaOrdenar' => false))
            ->coluna("IF(Vencimento IS NULL, CONCAT('Saldo ', MAX(Banco)), ELT(DAYOFWEEK(Vencimento), 'Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb')) as Dia", 'Dia', array('titulo' => true, 'colunaOrdenar' => false))
            ->coluna('SUM(Receber) as Receber_Total', 'A receber (+)', $valor)
            ->coluna('SUM(Projecao_Entrada) as Entrada_Total', 'Projeção (+)', $valor)
            ->coluna('SUM(Pagar) as Pagar_Total', 'A pagar (-)', $valor)
            ->coluna('SUM(Projecao_Saida) as Saida_Total', 'Projeção (-)', $valor)
            ->coluna($corrido("SUM(Saldo_Banco) + {$entradas} - SUM(Projecao_Saida)") . ' as Saldo_Projetado', 'Saldo projetado', $saldo)
            // O real só anda de hoje em diante (grid.php:926).
            ->coluna($corrido("SUM(Saldo_Banco) + IF(Vencimento >= CURDATE(), {$entradas} - SUM(Projecao_Saida_Real), 0)") . ' as Saldo_Real', 'Saldo real', $saldo)
            ->coluna('SUM(Recebido) as Recebido_Total', 'Recebido (+)', $valor)
            ->coluna('SUM(Pago) as Pago_Total', 'Pago (-)', $valor)
            ->coluna($corrido('SUM(Recebido) + SUM(Pago)') . ' as Saldo_Realizado', 'Saldo realizado', $saldo)
            ->parametro('Periodo', 'Data', 'data')
            ->parametro('Empresa', 'Empresa', opcoes: array((string) $contexto->empresa => 'Atual'), todos: 'Todas')
            ->parametro('SaldoBancario', 'Incluir saldo bancário', opcoes: array('N' => 'Não'), todos: 'Sim')
            ->parametro('Cobranca', 'Incluir títulos em cobrança', opcoes: array('N' => 'Não'), todos: 'Sim')
            ->conforme(static fn (array $valores): Definicao => self::com($contexto, $valores));
        // Sem período não se lê a base inteira; o CSV, que não pede filtro, sai vazio.
        return ($temPeriodo ? $grade : $grade->filtroObrigatorio()->onde('1 = 0'))->definicao();
    }

    /**
     * @param array<string, mixed> $filtro
     * @return list<string>
     */
    private static function fontes(Contexto $contexto, mixed $periodo, array $filtro): array
    {
        $empresa = ($filtro['Empresa'] ?? '') === '' ? null : $contexto->empresa;
        $da = static fn (string $tabela): string => $empresa === null ? '' : "{$tabela}_C004_Id = {$empresa}";
        $em = static fn (string $data): string => Filtro::clausula($data, 'data', $periodo);
        $semAgrupado = static fn (string $tabela): string => "({$tabela}_{$tabela}_Id_Agrupado <= 0 OR {$tabela}_{$tabela}_Id_Agrupado IS NULL) AND IFNULL({$tabela}_Flag_Cancelada, 'N') <> 'S'";
        $boleto = "IFNULL(NULLIF(T117_Data_Vencimento, '0000-00-00'), T002_Data_Vencimento)";
        $primeiro = "STR_TO_DATE(CONCAT(T018_Ano, '-', T018_Mes, '-01'), '%Y-%m-%d')";
        $projecao = "DATE_ADD({$primeiro}, INTERVAL LEAST(D014_Dia_Vencimento + 0, DAY(LAST_DAY({$primeiro}))) - 1 DAY)";
        $fontes = array(
            self::fonte($boleto, array('Receber' => 'T002_Valor_Total'), "T002 LEFT JOIN T117 ON T117_Id = T002_T117_Id AND IFNULL(T117_Flag_Cancelado, 'N') <> 'S'", array(
                $em($boleto), $da('T002'), Receber::ABERTO, $semAgrupado('T002'),
                // O perdido nunca entra; o de cobrança, conforme o filtro.
                "IFNULL(T002_Flag_Status, '1') <> '2'",
                ($filtro['Cobranca'] ?? '') === 'N' ? "IFNULL(T002_Flag_Status, '1') <> '3'" : '',
            )),
            // O pedido em romaneio (status 7) ainda não tem título: conta o que falta receber, na emissão.
            self::fonte(
                'T005_Data_Emissao',
                array('Receber' => "T005_Valor_Total - IFNULL((SELECT SUM(T019_Valor_Lancamento) FROM T019 WHERE T019_T005_Id = T005_Id AND IFNULL(T019_Flag_Excluido, 'N') <> 'S'), 0)"),
                'T005',
                array($em('T005_Data_Emissao'), $da('T005'), "T005_Flag_Status = '7'")
            ),
            self::fonte('T015_Data_Vencimento', array('Pagar' => 'T015_Valor_Total'), 'T015', array($em('T015_Data_Vencimento'), $da('T015'), Pagar::ABERTO, $semAgrupado('T015'))),
            self::fonte('T019_Data_Lancamento', array(
                'Recebido' => 'GREATEST(T019_Valor_Lancamento, 0)',
                'Pago' => 'LEAST(T019_Valor_Lancamento, 0)',
            ), 'T019', array($em('T019_Data_Lancamento'), $da('T019'), "IFNULL(T019_Flag_Excluido, 'N') <> 'S'", 'T019_Valor_Lancamento <> 0')),
            self::fonte($projecao, array(
                'Projecao_Entrada' => "IF(D014_Flag_Tipo = 'RC', T018_Valor_Saldo, 0)",
                // A conta de pagamento único sai da projeção assim que tem algo lançado.
                'Projecao_Saida' => "IF(D014_Flag_Tipo = 'PG' AND (IFNULL(D014_Flag_Pagamento_Unico, 'N') <> 'S' OR IFNULL(T018_Valor_Pagar, 0) + IFNULL(T018_Valor_Pago, 0) <= 0), T018_Valor_Saldo, 0)",
                'Projecao_Saida_Real' => "IF(D014_Flag_Tipo = 'PG', T018_Valor_Saldo, 0)",
            ), 'T018 INNER JOIN D014 ON D014_Id = T018_D014_Id', array(
                $em($projecao), $da('T018'), "T018_Valor_Saldo > 0 AND D014_Flag_Tipo IN ('RC', 'PG')",
                'T018_Ano > 0 AND T018_Mes > 0 AND D014_Dia_Vencimento > 0',
            )),
        );
        if (($filtro['SaldoBancario'] ?? '') !== 'N') {
            $fontes[] = self::fonte('NULL', array('Banco_Id' => 'D007_Id', 'Banco' => 'CONVERT(D007_Nome_Banco USING utf8mb4)', 'Saldo_Banco' => 'D007_Valor_Saldo'), 'D007', array("D007_Flag_Ativo = 'S'", "D007_Flag_Fluxo_Caixa = 'S'", $da('D007')));
        }
        return $fontes;
    }

    /**
     * @param array<string, string> $valores coluna => expressão; as outras saem zeradas
     * @param list<string> $onde
     */
    private static function fonte(string $dia, array $valores, string $origem, array $onde): string
    {
        $campos = array();
        foreach (self::COLUNAS as $coluna) {
            $campos[] = match ($coluna) {
                'Vencimento' => $dia,
                'Banco' => $valores[$coluna] ?? "''",
                default => $valores[$coluna] ?? '0',
            } . ' AS ' . $coluna;
        }
        return 'SELECT ' . implode(', ', $campos) . ' FROM ' . $origem . ' WHERE ' . implode(' AND ', array_filter($onde, static fn (string $parte): bool => $parte !== ''));
    }
}
