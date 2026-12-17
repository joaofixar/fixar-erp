<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * As parcelas da OC (T226), legado est016FormPagamento (est016/form.php:1546-1644) e
 * EST016::atualizarParcelas (EST016.php:2223-2520). A simulação e a geração leem T224_Valor_Total,
 * que a procedure já grava com serviços e agregados e sem as trocas, inclusive o ramo bruto, o
 * FCP-ST e o status 11 (T224_Gravar_Totalizacao_3.sql:118-129). O formulário do legado soma os
 * serviços de novo por cima dessa coluna (form.php:1572-1583); aqui não.
 */
final class Parcelas
{
    public const DIA = 'Por favor, insira um dia válido';
    public const PRAZO = 'Digite o número de dias.';
    public const DATA = 'Digite uma data a partir de hoje (DD/MM/AAAA).';

    /** T224_Valor_Total já inclui serviços e agregados e abate as trocas (sql:118-129). EST016.php:2282 divide essa coluna. */
    private const BASE = "SELECT 'fx_base_parcelas' AS fx_origem, T224_Valor_Total AS total,"
        . ' T224_Valor_Frete, T224_Valor_ICMS_Substituicao_Retencao, T224_Valor_Total_IPI FROM T224 WHERE T224_Id = ?';

    /** form.php:1561-1597: 0 = A COMBINAR; o asterisco marca a parcela com juros. */
    public static function simulacao(Contexto $contexto, string $ordem): array
    {
        $total = self::cabeca($contexto, $ordem)['total'];
        [$tipo, $taxa, $isentas] = self::juros($contexto);
        $opcoes = array('0' => 'A COMBINAR');
        for ($i = 1; $i <= 24; $i++) {
            $parcela = $i <= $isentas ? $total / $i : self::comJuros($total, $tipo, $taxa, $i);
            $rotulo = str_pad((string) $i, 2, '0', STR_PAD_LEFT) . ' x - ' . self::br($parcela ?? 0.0);
            $opcoes[(string) $i] = $i > $isentas
                ? $rotulo . '* = ' . self::br($i * round($parcela ?? 0.0, 2))
                : $rotulo . ' = ' . self::br($total);
        }
        return $opcoes;
    }

    /** @return array{total: float, frete: float, st: float, ipi: float} */
    public static function cabeca(Contexto $contexto, string $ordem): array
    {
        $linhas = $contexto->banco?->consultar(self::BASE, array($ordem));
        $linha = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        return array(
            'total' => (float) ($linha['total'] ?? 0),
            'frete' => (float) ($linha['T224_Valor_Frete'] ?? 0),
            'st' => (float) ($linha['T224_Valor_ICMS_Substituicao_Retencao'] ?? 0),
            'ipi' => (float) ($linha['T224_Valor_Total_IPI'] ?? 0),
        );
    }

    /**
     * EST016.php:2223-2520. O tipo escolhido decide intervalo ou dia fixo (o legado decide pelo campo
     * preenchido). A data do primeiro vencimento não pode ser passada.
     */
    public static function gerar(Contexto $contexto, string $ordem, array $dados): array
    {
        $banco = $contexto->banco;
        $n = (int) ($dados['parcelas'] ?? 0);
        if ($banco === null || $n < 0 || $n > 24) {
            return array('ok' => false, 'geral' => Precos::FALHA);
        }
        if ($n === 0) {
            return self::gravar($contexto, array(
                'DELETE FROM T226 WHERE T226_T224_Id = ' . $ordem,
                "UPDATE T224 SET T224_Prazos_Pagamentos = '' WHERE T224_Id = " . $ordem,
            ));
        }
        $porData = ($dados['primeiroTipo'] ?? '') === 'Data';
        $primeiro = trim((string) ($dados['primeiro'] ?? ''));
        $fixo = ($dados['diasTipo'] ?? '') === 'F';
        $dias = trim((string) ($dados['dias'] ?? ''));
        $hoje = date('Y-m-d');
        $erros = array();
        if ($porData) {
            $data = \DateTime::createFromFormat('!d/m/Y', $primeiro);
            $vencimento = $data instanceof \DateTime && $data->format('d/m/Y') === $primeiro ? $data->format('Y-m-d') : '';
            if ($vencimento === '' || $vencimento < $hoje) {
                $erros['primeiro'] = self::DATA;
            }
        } elseif (!ctype_digit($primeiro)) {
            $erros['primeiro'] = self::PRAZO;
        }
        if (!ctype_digit($dias) || ($fixo && ((int) $dias < 1 || (int) $dias > 31))) {
            $erros['dias'] = $fixo ? self::DIA : self::PRAZO;
        }
        if ($erros !== array()) {
            return array('ok' => false, 'erros' => $erros);
        }
        $vencimento = $porData ? $vencimento : date('Y-m-d', strtotime('+' . $primeiro . ' day', strtotime($hoje)));
        $prazo1 = (int) ((new \DateTime($hoje))->diff(new \DateTime($vencimento))->days);

        $cabeca = self::cabeca($contexto, $ordem);
        // EST016.php:2287-2297: frete, ST e IPI saem da divisão e voltam na primeira parcela.
        $naPrimeira = 0.0;
        if ($contexto->configuracao('usarFretePrimeiraParcela') === 'S' && ($dados['frete'] ?? '') === 'S') {
            $naPrimeira += $cabeca['frete'];
        }
        if (($dados['st'] ?? '') === 'S') {
            $naPrimeira += $cabeca['st'];
        }
        if (($dados['ipi'] ?? '') === 'S') {
            $naPrimeira += $cabeca['ipi'];
        }
        $total = $cabeca['total'] - $naPrimeira;

        [$tipo, $taxa, $isentas] = self::juros($contexto);
        $juros = 0.0;
        $parcela = $n > 0 ? $total / $n : 0.0;
        if ($n > $isentas && $taxa > 0) {
            $parcela = self::comJuros($total, $tipo, $taxa, $n) ?? $parcela;
            $juros = $parcela - $total / $n;
        }
        $taxaDaParcela = $n > $isentas ? $taxa : 0.0;
        $diferenca = $n <= $isentas ? $total - round(round($parcela, 2) * $n, 2) : 0.0;

        $antigos = $banco->consultar('SELECT T226_Numero_Parcela, T226_D031_Id FROM T226 WHERE T226_T224_Id = ?', array($ordem));
        $portadores = is_array($antigos) ? array_column($antigos, 'T226_D031_Id', 'T226_Numero_Parcela') : array();
        $portador = ctype_digit((string) ($dados['portador'] ?? '')) && (int) $dados['portador'] > 0 ? (string) $dados['portador'] : '';

        $passos = array('DELETE FROM T226 WHERE T226_T224_Id = ' . $ordem);
        $primeiraData = self::primeiraDoDiaFixo((int) $dias, $vencimento);
        for ($x = 1; $x <= $n; $x++) {
            $valor = round($parcela, 2) + ($x === 1 ? $diferenca + $naPrimeira : 0.0);
            if ($x === 1) {
                [$data, $prazo] = array(Literal::texto($vencimento), (string) $prazo1);
            } elseif ($fixo) {
                $noMes = date('Y-m-d', strtotime('+' . ($x - 1) . ' month', strtotime($primeiraData)));
                [$data, $prazo] = array('DATE_ADD(' . Literal::texto($primeiraData) . ', INTERVAL ' . ($x - 1) . ' MONTH)', 'DATEDIFF(' . Literal::texto($noMes) . ', CURRENT_DATE())');
            } else {
                $dias1 = (int) $dias * ($x - 1) + $prazo1;
                [$data, $prazo] = array('DATE_ADD(CURRENT_DATE(), INTERVAL ' . $dias1 . ' DAY)', (string) $dias1);
            }
            $gravado = (string) ($portadores[(string) $x] ?? '');
            $doPortador = $portador !== '' ? $portador : (ctype_digit($gravado) ? $gravado : '');
            $passos[] = 'INSERT INTO T226 (T226_T224_Id, T226_D031_Id, T226_Numero_Parcela, T226_Prazos_Dias, T226_Data_Vencimento, T226_Taxa_Juros, T226_Valor_Juros, T226_Valor_Parcela)'
                . ' VALUES (' . $ordem . ', ' . ($doPortador === '' ? 'NULL' : $doPortador) . ', ' . $x . ', ' . $prazo . ', ' . $data . ', '
                . self::sql($taxaDaParcela) . ', ' . self::sql($juros) . ', ' . self::sql($valor) . ')';
        }
        // EST016.php:2504-2515.
        $passos[] = 'UPDATE T224 SET T224_Pgto_Parcelas = ' . $n . ', T224_Pgto_Primeiro_Vcto_Tipo = ' . Literal::texto($porData ? 'Data' : 'Dias') . ','
            . ' T224_Pgto_Primeiro_Vcto_Valor = ' . Literal::texto($primeiro) . ', T224_Pgto_Dias_Vcto_Tipo = ' . Literal::texto($fixo ? 'Dia Fixo' : 'Intervalo') . ','
            . ' T224_Pgto_Dias_Vcto_Valor = ' . Literal::texto($dias) . ', T224_Pgto_Portador = ' . ($portador === '' ? 'NULL' : $portador) . ','
            . ' T224_Pgto_Data = CURRENT_TIMESTAMP(), T224_Pgto_C007_Id = ' . $contexto->usuario . ' WHERE T224_Id = ' . $ordem;
        return self::gravar($contexto, $passos);
    }

    /** EST016.php:2411-2455: o dia fixo deste mês, avançado até ficar depois do primeiro vencimento. */
    private static function primeiraDoDiaFixo(int $dia, string $vencimento): string
    {
        $ano = (int) date('Y');
        $mes = (int) date('m');
        $dia = max(1, $dia);
        while (!checkdate($mes, $dia, $ano)) {
            $dia--;
        }
        $primeira = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
        $aux = date('Y-m-d', strtotime('+1 month', strtotime($primeira)));
        while (strtotime($vencimento) > strtotime($aux) || date('m', strtotime($aux)) === date('m', strtotime($vencimento))) {
            $aux = date('Y-m-d', strtotime('+1 month', strtotime($aux)));
            $primeira = date('Y-m-d', strtotime('+1 month', strtotime($primeira)));
        }
        return $primeira;
    }

    /** @return array{0: string, 1: float, 2: int} */
    private static function juros(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT C004_Tipo_Juros, C004_Taxa_Juros, C004_Parcelas_Isentas_Juros FROM C004 WHERE C004_Id = ?', array($contexto->empresa));
        $c004 = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        return array((string) ($c004['C004_Tipo_Juros'] ?? ''), (float) ($c004['C004_Taxa_Juros'] ?? 0), (int) ($c004['C004_Parcelas_Isentas_Juros'] ?? 0));
    }

    /** gJurosSimples e gJurosCompostos: a parcela, com 2 casas. null = sem tipo de juros. */
    private static function comJuros(float $total, string $tipo, float $taxa, int $n): ?float
    {
        $t = $taxa / 100;
        return match ($tipo) {
            'S' => round($total * (1 + $t * $n) / $n, 2),
            'C' => round($total * ((1 + $t) ** $n) / $n, 2),
            default => null,
        };
    }

    /** @param list<string> $passos */
    private static function gravar(Contexto $contexto, array $passos): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => Precos::FALHA);
        }
        foreach ($passos as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => Precos::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Precos::FALHA);
        }
        return array('ok' => true);
    }

    private static function br(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }

    private static function sql(float $valor): string
    {
        return Literal::texto(number_format($valor, 5, '.', ''));
    }
}
