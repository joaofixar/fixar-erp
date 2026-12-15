<?php

namespace Fx\Dominio\Fiscal;

/**
 * A observação fiscal da nota (T007_Observacao_Nota_Fiscal_1) e as informações adicionais do item
 * (T008_Informacoes_Adicionais), sem banco.
 *
 * montar() é o "Agrega as observações fiscais" do VEN012::gerarNotaFiscal (VEN012.php:4227-4300):
 * pedido, vendedor, OC, área, contato e tipo de frete conforme a C031, a observação da empresa e a
 * do pedido, o endereço de entrega e o de redespacho. O ';' é a quebra de linha da DANFE.
 *
 * trocar() é o que o gerarNFTotalizar fazia depois (ven012/form_func-ajax.php:1037-1200): no texto
 * da CFOP, [CAMPO] vira o valor da coluna (sem o prefixo da tabela; número com casas no formato
 * brasileiro) e [FORMULA: expr] vira a conta. O legado fazia a conta com eval; aqui a conta passa por
 * um leitor de expressão que só aceita número, + - * / e parênteses.
 */
final class ObservacaoDaNota
{
    public const LIMITE = 2000;

    /**
     * @param array<string, mixed> $p o cabeçalho do pedido, com as colunas do gerarNotaFiscal
     * @param array<string, string> $config chaves da C031 exibirObservacao*NF e exibirTipoFreteNaNF
     * @param array<string, mixed>|null $redespacho a D148 do redespacho, com D020_Nome_Cidade e D018_UF
     */
    public static function montar(array $p, array $config, ?array $redespacho = null): string
    {
        $sim = static fn (string $chave): bool => ($config[$chave] ?? '') === 'S';
        $texto = static fn (string $coluna): string => trim((string) ($p[$coluna] ?? ''));
        $obs = '';
        if ($texto('T005_Observacao') !== '' && $sim('exibirObservacaoClienteNF')) {
            $obs .= $texto('T005_Observacao') . ' ';
        }
        if ($sim('exibirObservacaoPedidonaNF')) {
            $obs .= 'PEDIDO: ' . $texto('T005_Id');
        }
        if ($sim('exibirObservacaoVendedornaNF')) {
            $obs .= ' VENDEDOR: ' . mb_substr($texto('C007_Primeiro_Nome'), 0, 12);
        }
        if ($texto('T005_Ordem_Compra') !== '' && $sim('exibirObservacaoOCnaNF')) {
            $obs .= ' OC: ' . $texto('T005_Ordem_Compra');
        }
        $obs .= ';';
        if ($texto('T005_Cliente_Area') !== '' && $sim('exibirObservacaoAreaClientenaNF')) {
            $obs .= ' AREA: ' . $texto('T005_Cliente_Area') . ' ';
        }
        if ((int) ($p['T005_D013_Id'] ?? 0) > 0 && $sim('exibirObservacaoContatonaNF')) {
            $obs .= ' CONTATO: ' . mb_substr($texto('D013_Nome_Contato'), 0, 12);
        }
        if ((int) ($p['T005_D036_Id'] ?? 0) > 0 && $sim('exibirTipoFreteNaNF')) {
            $obs .= ' TIPO FRETE: ' . mb_substr($texto('D036_Tipo_Transporte'), 0, 12) . ' ';
        }
        $obs .= ';';
        if ($texto('C004_Observacao_Fiscal') !== '') {
            $obs .= $texto('C004_Observacao_Fiscal') . ' ';
        }
        if ($texto('T005_Observacao_Nota_Fiscal') !== '') {
            $obs .= "\n" . $texto('T005_Observacao_Nota_Fiscal') . ';';
        }
        if ((int) ($p['T005_D148_Id_Entrega'] ?? 0) > 0) {
            $obs .= ' ENDEREÇO DE ENTREGA: ' . self::endereco(array(
                'nome' => $texto('D148_Nome'), 'rua' => $texto('D148_Rua'), 'numero' => $texto('D148_Numero'),
                'complemento' => $texto('D148_Complemento'), 'cidade' => $texto('entregaCidade'),
                'uf' => $texto('entregaUf'), 'bairro' => $texto('D148_Bairro'), 'cep' => $texto('D148_Cep'),
            ));
        }
        if ($redespacho !== null) {
            $r = static fn (string $coluna): string => trim((string) ($redespacho[$coluna] ?? ''));
            $obs .= ' ENDEREÇO DE REDESPACHO: ' . self::endereco(array(
                'nome' => $r('D148_Nome'), 'rua' => $r('D148_Rua'), 'numero' => $r('D148_Numero'),
                'complemento' => $r('D148_Complemento'), 'cidade' => $r('D020_Nome_Cidade'),
                'uf' => $r('D018_UF'), 'bairro' => $r('D148_Bairro'), 'cep' => $r('D148_Cep'),
            ));
        }
        return $obs;
    }

    /**
     * Troca [CAMPO] e [FORMULA: expr] pelos valores da linha (coluna sem o prefixo: T008_Valor_IPI → VALOR_IPI).
     *
     * @param array<string, mixed> $linha
     */
    public static function trocar(string $modelo, array $linha): string
    {
        if (!str_contains($modelo, '[')) {
            return $modelo;
        }
        $campos = array();
        foreach ($linha as $coluna => $valor) {
            if (!is_string($coluna) || ctype_digit($coluna)) {
                continue;
            }
            $campos[strtoupper((string) preg_replace('#^[^_]+_#', '', $coluna))] = $valor;
        }
        // Chave mais longa primeiro: VALOR_ICMS_ST não pode virar o valor de VALOR_ICMS + "_ST".
        uksort($campos, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $texto = $modelo;
        foreach ($campos as $chave => $valor) {
            $texto = str_replace('[' . $chave . ']', self::exibir($valor), $texto);
        }
        return (string) preg_replace_callback('/\[FORMULA:\s*([^\]]+)\]/i', static function (array $m) use ($campos): string {
            $conta = strtoupper($m[1]);
            foreach ($campos as $chave => $valor) {
                $numero = is_numeric($valor) ? str_replace(',', '.', (string) $valor) : '0';
                $conta = (string) preg_replace('/\b' . preg_quote($chave, '/') . '\b/', $numero, $conta);
            }
            $conta = (string) preg_replace('/(?<=\d),(?=\d)/', '.', $conta);
            $resultado = self::conta($conta);
            return $resultado === null ? $m[0] : self::exibir(number_format($resultado, 6, '.', ''));
        }, $texto);
    }

    /** O gCorrigeNumero do legado para número com casas: 1234.5 → 1.234,50. */
    private static function exibir(mixed $valor): string
    {
        $texto = (string) $valor;
        if (preg_match('#^-?[0-9]+\.[0-9]+$#', $texto) === 1) {
            return number_format((float) $texto, 2, ',', '.');
        }
        return $texto;
    }

    /** @param array<string, string> $e */
    private static function endereco(array $e): string
    {
        $rua = $e['numero'] !== '' ? $e['rua'] . ', ' . $e['numero'] : $e['rua'];
        if ($e['complemento'] !== '') {
            $rua .= ' - ' . $e['complemento'];
        }
        return $e['nome'] . ', ' . $rua . ' - ' . $e['cidade'] . ' - ' . $e['uf'] . ' - Bairro: ' . $e['bairro'] . ' - CEP: ' . $e['cep'] . '; ';
    }

    /** A conta de [FORMULA]: número, + - * / e parênteses. null quando não é só isso (o legado deixava como estava). */
    public static function conta(string $expressao): ?float
    {
        if (preg_match('/^[0-9\.\+\-\*\/\(\)\s]+$/', $expressao) !== 1) {
            return null;
        }
        preg_match_all('/\d+(?:\.\d+)?|[\+\-\*\/\(\)]/', $expressao, $m);
        $fichas = $m[0];
        $i = 0;
        try {
            $valor = self::soma($fichas, $i);
        } catch (\RuntimeException) {
            return null;
        }
        return $i === count($fichas) ? $valor : null;
    }

    /** @param list<string> $f */
    private static function soma(array $f, int &$i): float
    {
        $valor = self::produto($f, $i);
        while (isset($f[$i]) && ($f[$i] === '+' || $f[$i] === '-')) {
            $op = $f[$i++];
            $direita = self::produto($f, $i);
            $valor = $op === '+' ? $valor + $direita : $valor - $direita;
        }
        return $valor;
    }

    /** @param list<string> $f */
    private static function produto(array $f, int &$i): float
    {
        $valor = self::fator($f, $i);
        while (isset($f[$i]) && ($f[$i] === '*' || $f[$i] === '/')) {
            $op = $f[$i++];
            $direita = self::fator($f, $i);
            if ($op === '/' && $direita == 0.0) {
                throw new \RuntimeException('divisão por zero');
            }
            $valor = $op === '*' ? $valor * $direita : $valor / $direita;
        }
        return $valor;
    }

    /** @param list<string> $f */
    private static function fator(array $f, int &$i): float
    {
        $ficha = $f[$i] ?? throw new \RuntimeException('fim');
        $i++;
        if ($ficha === '-') {
            return -self::fator($f, $i);
        }
        if ($ficha === '+') {
            return self::fator($f, $i);
        }
        if ($ficha === '(') {
            $valor = self::soma($f, $i);
            if (($f[$i] ?? '') !== ')') {
                throw new \RuntimeException('parêntese');
            }
            $i++;
            return $valor;
        }
        if (!is_numeric($ficha)) {
            throw new \RuntimeException('ficha');
        }
        return (float) $ficha;
    }
}
