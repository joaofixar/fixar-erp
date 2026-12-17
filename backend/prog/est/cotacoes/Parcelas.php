<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * As parcelas da cotação (T220), legado est015FormPagamentos (est015/form.php:3007-3260). A simulação
 * é a do legado: o rótulo de cada número de parcelas traz valor e total (form.php:3060-3075).
 */
final class Parcelas
{
    public const DIA = 'Por favor, insira um dia válido';
    public const PRAZO = 'Digite o número de dias.';
    public const DATA = 'Digite uma data a partir de hoje (DD/MM/AAAA).';

    /** form.php:3043-3075: 0 = A COMBINAR; o asterisco marca a parcela com juros. */
    public static function simulacao(Contexto $contexto, string $cotacao): array
    {
        $banco = $contexto->banco;
        $linhas = $banco?->consultar('SELECT T218_Valor_Total, (SELECT SUM(T223_Quantidade_Confirmada * T223_Valor_Unitario) FROM T223 WHERE T223_T218_Id = T218_Id) AS servicos'
            . ' FROM T218 WHERE T218_Id = ' . $cotacao);
        $total = is_array($linhas) && isset($linhas[0]) ? (float) ($linhas[0]['T218_Valor_Total'] ?? 0) + (float) ($linhas[0]['servicos'] ?? 0) : 0.0;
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

    /**
     * EST015::est015atualizarParcelas (EST015.php:3691-3991). Refaz as parcelas da cotação. O tipo
     * escolhido decide intervalo ou dia fixo (o legado decide pelo campo preenchido). A data do
     * primeiro vencimento não pode ser passada: o legado usaria a distância em dias para frente.
     */
    public static function gerar(Contexto $contexto, string $cotacao, array $dados): array
    {
        $banco = $contexto->banco;
        $n = (int) ($dados['parcelas'] ?? 0);
        if ($banco === null || $n < 0 || $n > 24) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        if ($n === 0) {
            return self::gravar($contexto, $cotacao, array('DELETE FROM T220 WHERE T220_T218_Id = ' . $cotacao));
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

        $linhas = $banco->consultar('SELECT T218_Valor_Total, T218_Valor_Frete, T218_Valor_ST, T218_Valor_Total_IPI FROM T218 WHERE T218_Id = ' . $cotacao);
        $t218 = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        // EST015.php:3767-3778: frete, ST e IPI saem da divisão e voltam na primeira parcela.
        $naPrimeira = 0.0;
        if ($contexto->configuracao('usarFretePrimeiraParcela') === 'S' && ($dados['frete'] ?? '') === 'S') {
            $naPrimeira += (float) ($t218['T218_Valor_Frete'] ?? 0);
        }
        if (($dados['st'] ?? '') === 'S') {
            $naPrimeira += (float) ($t218['T218_Valor_ST'] ?? 0);
        }
        if (($dados['ipi'] ?? '') === 'S') {
            $naPrimeira += (float) ($t218['T218_Valor_Total_IPI'] ?? 0);
        }
        $total = (float) ($t218['T218_Valor_Total'] ?? 0) - $naPrimeira;

        // EST015.php:3780-3813.
        [$tipo, $taxa, $isentas] = self::juros($contexto);
        $juros = 0.0;
        $parcela = $total / $n;
        if ($n > $isentas && $taxa > 0) {
            $parcela = self::comJuros($total, $tipo, $taxa, $n) ?? $parcela;
            $juros = $parcela - $total / $n;
        }
        $taxaDaParcela = $n > $isentas ? $taxa : 0.0;
        $diferenca = $n <= $isentas ? $total - round(round($parcela, 2) * $n, 2) : 0.0;

        $antigos = $banco->consultar('SELECT T220_Numero_Parcela, T220_D031_Id FROM T220 WHERE T220_T218_Id = ' . $cotacao);
        $portadores = is_array($antigos) ? array_column($antigos, 'T220_D031_Id', 'T220_Numero_Parcela') : array();
        $portador = ctype_digit((string) ($dados['portador'] ?? '')) && (int) $dados['portador'] > 0 ? (string) $dados['portador'] : '';

        $passos = array('DELETE FROM T220 WHERE T220_T218_Id = ' . $cotacao);
        $primeiraData = self::primeiraDoDiaFixo((int) $dias, $vencimento);
        for ($x = 1; $x <= $n; $x++) {
            $valor = round($parcela, 2) + ($x === 1 ? $diferenca + $naPrimeira : 0.0);
            if ($x === 1) {
                [$data, $prazo] = array("'" . $vencimento . "'", (string) $prazo1);
            } elseif ($fixo) {
                // EST015.php:3936-3960: o vencimento soma meses no MySQL; o prazo, no PHP.
                [$data, $prazo] = array("DATE_ADD('" . $primeiraData . "', INTERVAL " . ($x - 1) . ' MONTH)', "DATEDIFF('" . date('Y-m-d', strtotime('+' . ($x - 1) . ' month', strtotime($primeiraData))) . "', CURRENT_DATE())");
            } else {
                $dias1 = (int) $dias * ($x - 1) + $prazo1;
                [$data, $prazo] = array('DATE_ADD(CURRENT_DATE(), INTERVAL ' . $dias1 . ' DAY)', (string) $dias1);
            }
            $doPortador = $portador !== '' ? $portador : (string) ($portadores[(string) $x] ?? '');
            $passos[] = 'INSERT INTO T220 (T220_T218_Id, T220_D031_Id, T220_Numero_Parcela, T220_Prazos_Dias, T220_Data_Vencimento, T220_Taxa_Juros, T220_Valor_Juros, T220_Valor_Parcela)'
                . ' VALUES (' . $cotacao . ', ' . ($doPortador === '' ? 'NULL' : $doPortador) . ', ' . $x . ', ' . $prazo . ', ' . $data . ', '
                . self::sql($taxaDaParcela) . ', ' . self::sql($juros) . ', ' . self::sql($valor) . ')';
        }
        // EST015.php:3973-3984.
        $passos[] = 'UPDATE T218 SET T218_Pgto_Parcelas = ' . $n . ", T218_Pgto_Primeiro_Vcto_Tipo = '" . ($porData ? 'Data' : 'Dias') . "',"
            . " T218_Pgto_Primeiro_Vcto_Valor = '" . $primeiro . "', T218_Pgto_Dias_Vcto_Tipo = '" . ($fixo ? 'Dia Fixo' : 'Intervalo') . "',"
            . " T218_Pgto_Dias_Vcto_Valor = '" . $dias . "', T218_Pgto_Portador = " . ($portador === '' ? 'NULL' : $portador) . ','
            . ' T218_Pgto_Data = CURRENT_TIMESTAMP(), T218_Pgto_C007_Id = ' . $contexto->usuario . ' WHERE T218_Id = ' . $cotacao;
        return self::gravar($contexto, $cotacao, $passos);
    }

    /**
     * EST015.php:3890-3933: o dia fixo deste mês (recuado até ser válido), avançado mês a mês até
     * ficar depois do primeiro vencimento e fora do mês dele.
     */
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

    /** C004_Tipo_Juros, C004_Taxa_Juros, C004_Parcelas_Isentas_Juros (form.php:3036-3040). */
    private static function juros(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT C004_Tipo_Juros, C004_Taxa_Juros, C004_Parcelas_Isentas_Juros FROM C004 WHERE C004_Id = ' . $contexto->empresa);
        $c004 = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
        return array((string) ($c004['C004_Tipo_Juros'] ?? ''), (float) ($c004['C004_Taxa_Juros'] ?? 0), (int) ($c004['C004_Parcelas_Isentas_Juros'] ?? 0));
    }

    /** gJurosSimples e gJurosCompostos (funcoesGerais.php): a parcela, com 2 casas. null = sem tipo de juros. */
    private static function comJuros(float $total, string $tipo, float $taxa, int $n): ?float
    {
        $t = $taxa / 100;
        return match ($tipo) {
            'S' => round($total * (1 + $t * $n) / $n, 2),
            'C' => round($total * ((1 + $t) ** $n) / $n, 2),
            default => null,
        };
    }

    private static function gravar(Contexto $contexto, string $cotacao, array $passos): array
    {
        $banco = $contexto->banco;
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        foreach (array_merge($passos, Itens::refazerCotacao($cotacao)) as $sql) {
            if ($banco->executar($sql) === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => Itens::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        return array('ok' => true, 'chave' => $cotacao);
    }

    private static function br(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }

    private static function sql(float $valor): string
    {
        return number_format($valor, 5, '.', '');
    }
}
