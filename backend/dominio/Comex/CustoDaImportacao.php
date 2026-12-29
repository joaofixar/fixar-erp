<?php

namespace Fx\Dominio\Comex;

/**
 * O custo nacionalizado: rateia as despesas entre os itens e calcula bases, impostos e custo de cada um.
 * É a rotina T055_Gravar_Totalizacao do Hardness (scripts/sql/T055_Gravar_Totalizacao.sql), nos dois modelos
 * da D.I. (T075_Modelo_Calculos): 1, pelos valores do cabeçalho; 2, pelas despesas da T168.
 * Só faz a conta: quem chama lê e grava. As diferenças de propósito estão no ADR 0073.
 */
final class CustoDaImportacao
{
    public const SEM_MODELO = 'A D.I. está sem o modelo de cálculo (1 ou 2).';
    public const SEM_COTACAO = 'Informe a cotação da D.I. antes de calcular.';
    public const SEM_ITENS = 'A D.I. não tem itens para calcular.';
    public const ITEM_MANUAL = 'A D.I. tem item com cálculo manual, que não é calculado aqui.';
    public const SEM_CUSTO = 'Não dá para ratear pelo custo: os itens estão sem valor.';
    public const SEM_PESO = 'Não dá para ratear pelo peso: há itens sem peso líquido.';

    public const NEGATIVO = 'A D.I. tem item com valor ou peso negativo.';
    public const SEM_ICMS = 'Informe a alíquota de ICMS de todos os itens (0 quando não houver).';

    /** O que cada item acumula das despesas. */
    private const PARCELAS = array('II', 'IPI', 'PIS_COFINS', 'ICMS', 'custo', 'frete', 'seguro', 'thc', 'siscomex', 'afrmm', 'aduaneiras', 'acessorias', 'outras');

    /** Onde a despesa soma, por marca da T168. A base do PIS e a da COFINS são uma só (a rotina, linha 285). */
    private const MARCAS = array('II' => array('Base_II'), 'IPI' => array('Base_IPI'), 'PIS_COFINS' => array('Base_PIS', 'Base_COFINS'), 'ICMS' => array('Base_ICMS'), 'custo' => array('Custo'));

    private const TIPO_DESPESA = array('2' => 'thc', '3' => 'seguro', '4' => 'siscomex', '5' => 'afrmm', '6' => 'frete');

    private const TIPO = array('1' => 'outras', '2' => 'aduaneiras', '3' => 'acessorias');

    /**
     * @param array<string, mixed> $di linha da T075
     * @param list<array<string, mixed>> $itens linhas da T055
     * @param list<array<string, mixed>> $despesas linhas da T168
     * @param bool $afrmmSoMarcado o AFRMM entra na base do ICMS só pela marca, como na PO; na D.I. entra sempre (ADR 0073)
     * @return array{itens: array<int|string, array<string, float>>, adicoes: array<int|string, array<string, float>>, totais: array<string, float>, rateios: list<array{nome: string, valor: float, itens: array<int|string, float>}>}|string
     *   as colunas calculadas da T055 por item, a soma delas por adição e na D.I., e a parte de cada item em
     *   cada despesa; ou a mensagem, quando não dá para calcular
     */
    public static function calcular(array $di, array $itens, array $despesas, bool $afrmmSoMarcado = false): array|string
    {
        $modelo = (string) ($di['T075_Modelo_Calculos'] ?? '');
        $cotacao = self::n($di['T075_Cotacao_ME'] ?? 0);
        if ($modelo !== '1' && $modelo !== '2') {
            return self::SEM_MODELO;
        }
        if ($cotacao <= 0) {
            return self::SEM_COTACAO;
        }
        if ($itens === array()) {
            return self::SEM_ITENS;
        }
        $itens = array_column($itens, null, 'T055_Id');
        $custos = $pesos = $adicoes = $comFrete = array();
        $algumComFrete = false;
        foreach ($itens as $id => $item) {
            if (($item['T055_Flag_Calculo_Manual'] ?? '') === 'S') {
                return self::ITEM_MANUAL;
            }
            $quantidade = self::n($item['T055_Quantidade']);
            $custos[$id] = round(self::n($item['T055_Valor_Custo_Unitario']) * $quantidade, 6);
            $pesos[$id] = round(self::n($item['T055_Peso_Kg_Liquido_Unitario']) * $quantidade, 6);
            if ($custos[$id] < 0 || $pesos[$id] < 0) {
                return self::NEGATIVO;
            }
            if (($item['T055_Flag_Calculo_Manual'] ?? '') !== 'I' && !is_numeric($item['T055_Aliquota_ICMS'] ?? null)) {
                return self::SEM_ICMS;
            }
            $adicoes[$id] = (string) ($item['T055_Valor_Adicao'] ?? '');
            $marcado = ($item['T055_Flag_Frete'] ?? 'S') === 'S';
            $comFrete[$id] = $marcado ? $pesos[$id] : 0.0;
            $algumComFrete = $algumComFrete || $marcado;
        }

        $parcelas = array_fill_keys(array_keys($itens), array_fill_keys(self::PARCELAS, 0.0));
        $rateios = array();
        $aRatear = $modelo === '1' ? self::doCabecalho($di, $despesas, $cotacao) : self::dasDespesas($despesas);
        if (is_string($aRatear)) {
            return $aRatear;
        }
        foreach ($aRatear as $despesa) {
            if ($despesa['valor'] === 0.0 || ($despesa['soFrete'] && !$algumComFrete)) {
                continue;
            }
            $partes = self::partes($despesa['base'], $despesa['tipo'], $custos, $despesa['soFrete'] ? $comFrete : $pesos, $adicoes);
            if (is_string($partes)) {
                return $partes;
            }
            $rateio = self::fechar(array_map(static fn (float $parte): float => $despesa['valor'] * $parte, $partes), 6);
            $rateios[] = array('nome' => $despesa['nome'], 'valor' => $despesa['valor'], 'itens' => $rateio);
            foreach ($rateio as $id => $valor) {
                foreach ($despesa['em'] as $parcela) {
                    $parcelas[$id][$parcela] += $valor;
                }
            }
        }
        // A coluna do AFRMM guarda centavos.
        foreach (self::fechar(array_map(static fn (array $p): float => $p['afrmm'], $parcelas), 2) as $id => $valor) {
            $parcelas[$id]['afrmm'] = $valor;
        }

        $calculados = $porAdicao = array();
        foreach ($itens as $id => $item) {
            $calculados[$id] = self::item($di, $item, $modelo, $cotacao, $custos[$id], $pesos[$id], $parcelas[$id], $afrmmSoMarcado);
            $porAdicao[$adicoes[$id]][] = $calculados[$id];
        }
        return array(
            'itens' => $calculados,
            'adicoes' => array_map(self::somar(...), $porAdicao),
            'totais' => self::somar(array_values($calculados)),
            'rateios' => $rateios,
        );
    }

    /**
     * Modelo 1: os valores do cabeçalho, com o frete e o seguro em moeda estrangeira. As despesas da T168
     * entram pelo valor lançado, sem cotação, como no Hardness: a ficha do modelo 1 não tem o campo.
     *
     * @param array<string, mixed> $di
     * @param list<array<string, mixed>> $despesas
     * @return list<array{nome: string, valor: float, base: string, tipo: string, soFrete: bool, em: list<string>}>|string
     */
    private static function doCabecalho(array $di, array $despesas, float $cotacao): array|string
    {
        foreach ($despesas as $d) {
            if (($d['T168_Flag_Tipo'] ?? '') === 'F') {
                return self::porFormula($d);
            }
        }
        $bases = array('II', 'IPI', 'PIS_COFINS', 'ICMS');
        $valor = static fn (string $campo): float => self::n($di['T075_Valor_' . $campo] ?? 0);
        $linha = static fn (string $nome, float $valor, array $em, string $tipo = 'C', bool $soFrete = false): array => array('nome' => $nome, 'valor' => round($valor, 6), 'base' => '1', 'tipo' => $tipo, 'soFrete' => $soFrete, 'em' => $em);
        return array(
            $linha('Frete', $valor('Frete') * $cotacao, array('frete', ...$bases), 'P', true),
            $linha('THC', $valor('THC'), array('thc', ...$bases), ($di['T075_Calculo_THC'] ?? '1') === '1' ? 'C' : 'P'),
            $linha('Seguro', $valor('Seguro') * $cotacao, array('seguro', ...$bases)),
            $linha('Siscomex', $valor('SISCOMEX'), array('siscomex', 'aduaneiras', 'ICMS')),
            $linha('AFRMM', $valor('AFRMM'), array('afrmm')),
            $linha('Despesas', array_sum(array_map(static fn (array $d): float => self::n($d['T168_Valor'] ?? 0), $despesas)), array('outras')),
        );
    }

    /**
     * Modelo 2: cada despesa na sua cotação, com o valor confirmado (o pago) no lugar do previsto.
     *
     * @param list<array<string, mixed>> $despesas
     * @return list<array{nome: string, valor: float, base: string, tipo: string, soFrete: bool, em: list<string>}>|string
     */
    private static function dasDespesas(array $despesas): array|string
    {
        $linhas = array();
        foreach ($despesas as $d) {
            $nome = trim((string) ($d['T168_Descricao'] ?? ''));
            $base = (string) ($d['T168_Flag_Base_Rateio'] ?? '');
            $valor = self::n($d['T168_Valor_Confirmado'] ?? 0);
            if (!in_array($base, array('1', '2', '3'), true)) {
                return 'Escolha a base de rateio da despesa ' . $nome . '.';
            }
            if ($valor <= 0) {
                if (($d['T168_Flag_Tipo'] ?? '') === 'F') {
                    return self::porFormula($d);
                }
                $valor = self::n($d['T168_Valor'] ?? 0);
                if (($d['T168_Flag_ME'] ?? '') === 'S' && $valor !== 0.0) {
                    $cotacao = self::n($d['T168_Cotacao_ME'] ?? 0);
                    if ($cotacao <= 0) {
                        return 'Informe a cotação da despesa ' . $nome . '.';
                    }
                    $valor *= $cotacao;
                }
            }
            $em = array();
            foreach (self::MARCAS as $parcela => $marcas) {
                foreach ($marcas as $marca) {
                    if (($d['T168_Flag_Soma_' . $marca] ?? '') === 'S') {
                        $em[$parcela] = $parcela;
                    }
                }
            }
            $em[] = self::TIPO_DESPESA[(string) ($d['T168_Tipo_Despesa'] ?? '')] ?? null;
            $em[] = self::TIPO[(string) ($d['T168_Tipo'] ?? '')] ?? null;
            $linhas[] = array('nome' => $nome, 'valor' => round($valor, 6), 'base' => $base, 'tipo' => ($d['T168_Flag_Tipo_Rateio'] ?? '') === 'C' ? 'C' : 'P', 'soFrete' => false, 'em' => array_values(array_filter($em)));
        }
        return $linhas;
    }

    /**
     * shortcut: a fórmula do Hardness é código PHP guardado no banco e não roda aqui; trocar quando houver despesa por fórmula em uso.
     *
     * @param array<string, mixed> $despesa
     */
    private static function porFormula(array $despesa): string
    {
        return 'A despesa ' . trim((string) ($despesa['T168_Descricao'] ?? '')) . ' usa fórmula, que não é calculada aqui. Troque por valor fixo.';
    }

    /**
     * A parte de cada item, que soma 1. Base 1: a D.I. inteira; 2: primeiro entre as adições, pelo custo; 3: primeiro
     * entre as adições, pelo peso. Dentro da base, pelo custo (C) ou pelo peso (P).
     *
     * @param array<int|string, float> $custos
     * @param array<int|string, float> $pesos
     * @param array<int|string, string> $adicoes
     * @return array<int|string, float>|string
     */
    private static function partes(string $base, string $tipo, array $custos, array $pesos, array $adicoes): array|string
    {
        $medida = $tipo === 'C' ? $custos : $pesos;
        $entreAdicoes = $base === '3' ? $pesos : ($base === '2' ? $custos : $medida);
        $daAdicao = $medidaDaAdicao = array_fill_keys($adicoes, 0.0);
        foreach ($adicoes as $id => $adicao) {
            $daAdicao[$adicao] += $entreAdicoes[$id];
            $medidaDaAdicao[$adicao] += $medida[$id];
        }
        $total = array_sum($daAdicao);
        if ($total <= 0) {
            return $entreAdicoes === $custos ? self::SEM_CUSTO : self::SEM_PESO;
        }
        $partes = array();
        foreach ($adicoes as $id => $adicao) {
            if ($medidaDaAdicao[$adicao] <= 0 && $daAdicao[$adicao] > 0) {
                return $tipo === 'C' ? self::SEM_CUSTO : self::SEM_PESO;
            }
            $partes[$id] = $daAdicao[$adicao] > 0 ? $daAdicao[$adicao] / $total * $medida[$id] / $medidaDaAdicao[$adicao] : 0.0;
        }
        return $partes;
    }

    /**
     * Arredonda sem perder o total: a sobra vai, de unidade em unidade, para quem o arredondamento mais afastou.
     *
     * @param array<int|string, float> $valores
     * @return array<int|string, float>
     */
    private static function fechar(array $valores, int $casas): array
    {
        $fator = 10 ** $casas;
        $inteiros = $desvios = array();
        foreach ($valores as $id => $valor) {
            $inteiros[$id] = round($valor * $fator);
            $desvios[$id] = $valor * $fator - $inteiros[$id];
        }
        $sobra = (int) (round(array_sum($valores) * $fator) - array_sum($inteiros));
        $sobra > 0 ? arsort($desvios) : asort($desvios);
        foreach (array_slice(array_keys($desvios), 0, abs($sobra)) as $id) {
            $inteiros[$id] += $sobra <=> 0;
        }
        return array_map(static fn (float $inteiro): float => $inteiro / $fator, $inteiros);
    }

    /**
     * Bases, impostos e custo de um item. O item da DUIMP (T055_Flag_Calculo_Manual = I) mantém o frete, o seguro
     * e os impostos que vieram da Receita; sem alíquota de ICMS, mantém também o ICMS.
     *
     * @param array<string, mixed> $di
     * @param array<string, mixed> $item
     * @param array<string, float> $p
     * @return array<string, float>
     */
    private static function item(array $di, array $item, string $modelo, float $cotacao, float $custoMe, float $peso, array $p, bool $afrmmSoMarcado): array
    {
        $do = static fn (string $campo): float => self::n($item['T055_' . $campo] ?? 0);
        $soma = static fn (string $campo): bool => ($di['T075_Somar_' . $campo . '_Custo'] ?? '') === 'S';
        $quantidade = $do('Quantidade');
        $duimp = ($item['T055_Flag_Calculo_Manual'] ?? '') === 'I';
        $custo = round($custoMe * $cotacao, 6);
        $ii = $do('Aliquota_Imposto_Importacao') / 100;
        $ipi = $do('Aliquota_IPI') / 100;
        $pis = $do('Aliquota_PIS') / 100;
        $cofins = $do('Aliquota_COFINS') / 100;

        $total = array('Despesas_Aduaneira' => $p['aduaneiras'], 'Despesas' => $p['outras'], 'AFRMM' => $p['afrmm'], 'Siscomex' => $p['siscomex'], 'THC' => $p['thc'],
            'Frete' => $duimp ? $do('Valor_Total_Frete') : $p['frete'], 'Seguro' => $duimp ? $do('Valor_Total_Seguro') : $p['seguro']);
        $v = array();
        foreach ($total as $nome => $valor) {
            $v['Valor_Total_' . $nome] = round($valor, 6);
            $v['Valor_' . $nome] = self::porUnidade($valor, $quantidade, $nome === 'AFRMM' ? 2 : 6);
        }
        $v['Valor_Total_Custo'] = round($custoMe, 2);
        $v['Valor_Total_Aduaneira'] = round($custo + $total['Frete'] + $total['Despesas_Aduaneira'], 6);
        $v['Valor_Aduaneira'] = $v['Valor_Total_THC'];
        $v['Valor_Total_Despesas_Acessorias_Nota_Fiscal'] = round($p['acessorias'], 6);

        $impostos = array('Base_Imposto_Importacao', 'Imposto_Importacao', 'Base_IPI', 'IPI', 'Base_PIS', 'PIS', 'Base_COFINS', 'COFINS');
        if ($duimp) {
            foreach ($impostos as $nome) {
                $v['Valor_' . $nome] = $do('Valor_' . $nome);
            }
        } else {
            $v['Valor_Base_Imposto_Importacao'] = round($custo + $p['II'], 6);
            $v['Valor_Imposto_Importacao'] = round($v['Valor_Base_Imposto_Importacao'] * $ii, 6);
            $v['Valor_Base_IPI'] = round($custo + $p['IPI'] + $v['Valor_Imposto_Importacao'], 6);
            $v['Valor_IPI'] = round($v['Valor_Base_IPI'] * $ipi, 6);
            $v['Valor_Base_PIS'] = $v['Valor_Base_COFINS'] = round($custo + $p['PIS_COFINS'], 6);
            $v['Valor_PIS'] = round($v['Valor_Base_PIS'] * $pis, 6);
            $v['Valor_COFINS'] = round($v['Valor_Base_COFINS'] * $cofins, 6);
        }

        $icms = $do('Aliquota_ICMS');
        $icmsDaDuimp = $duimp && ($icms <= 0 || $icms >= 100);
        if ($icmsDaDuimp) {
            foreach (array('Base_ICMS_Sem_Reducao', 'Base_ICMS_Normal', 'Base_ICMS_Presumido', 'ICMS', 'ICMS_Presumido', 'ICMS_Pagar') as $nome) {
                $v['Valor_' . $nome] = $do('Valor_' . $nome);
            }
        } else {
            $reducao = max(0.0, $do('Percentual_Reducao_ICMS_Presumido') / 100);
            $v['Valor_Base_ICMS_Sem_Reducao'] = round($custo + $p['ICMS'] + $v['Valor_PIS'] + $v['Valor_COFINS'] + $v['Valor_IPI'] + $v['Valor_Imposto_Importacao'] + ($afrmmSoMarcado ? 0 : $total['AFRMM']), 6);
            $porDentro = $icms < 100 ? $v['Valor_Base_ICMS_Sem_Reducao'] * 100 / (100 - $icms) : 0.0;
            $v['Valor_Base_ICMS_Normal'] = round($porDentro, 2);
            $v['Valor_Base_ICMS_Presumido'] = round($porDentro * ($reducao > 0 ? $reducao : 1), 2);
            $v['Valor_ICMS'] = round($v['Valor_Base_ICMS_Normal'] * $icms / 100 * (1 - $reducao), 6);
            $v['Valor_ICMS_Presumido'] = round($v['Valor_Base_ICMS_Presumido'] * $do('Aliquota_ICMS_Presumido') / 100, 6);
            $v['Valor_ICMS_Pagar'] = round($v['Valor_ICMS'] - $v['Valor_ICMS_Presumido'], 6);
        }
        foreach (array(...$impostos, 'Base_ICMS_Sem_Reducao', 'Base_ICMS_Normal', 'Base_ICMS_Presumido', 'ICMS', 'ICMS_Presumido', 'ICMS_Pagar') as $nome) {
            $v['Valor_Total_' . $nome] = $v['Valor_' . $nome];
        }
        // O custo do produto já está na base do II. O Hardness o soma outra vez (ADR 0073).
        $v['Valor_Total_Preco_Nota_Fiscal'] = round($v['Valor_Base_Imposto_Importacao'] + $v['Valor_Imposto_Importacao'] + $v['Valor_PIS'] + $v['Valor_COFINS'], 6);
        $v['Valor_Preco_Unitario_Nota_Fiscal'] = self::porUnidade($v['Valor_Total_Preco_Nota_Fiscal'], $quantidade);

        // O acréscimo vem depois das bases e dos totais: só muda o imposto do item e o custo.
        if (!$duimp) {
            foreach (array('Imposto_Importacao', 'IPI', 'PIS', 'COFINS') as $nome) {
                $v['Valor_' . $nome] = round($v['Valor_' . $nome] * (1 + $do('Percentual_Acrescimo_Impostos') / 100), 6);
            }
        }

        $cambio = $do('Cotacao_CC') ?: (self::n($di['T075_Cotacao_CC'] ?? 0) ?: $cotacao);
        $despesas = $modelo === '2' ? $p['custo'] : $total['Despesas_Aduaneira'] + $total['THC'] + $total['Despesas'] + $total['Frete']
            + ($soma('Seguro') ? $total['Seguro'] : 0) + ($soma('AFRMM') ? $total['AFRMM'] : 0);
        $v['Valor_Total_Custo_Final'] = round($custoMe * $cambio + $despesas + $v['Valor_Imposto_Importacao']
            + ($soma('PIS') ? $v['Valor_PIS'] : 0) + ($soma('COFINS') ? $v['Valor_COFINS'] : 0)
            + ($soma('ICMS_Pagar') ? $v['Valor_ICMS_Pagar'] : 0) + ($soma('IPI') ? $v['Valor_IPI'] : 0), 2);
        $v['Valor_Custo_Final_Unitario'] = self::porUnidade($v['Valor_Total_Custo_Final'], $quantidade);

        $credito = $do('Aliquota_ICMS_PIS_COFINS') / 100;
        $divisor = (1 - $pis - $cofins) * (1 - $credito);
        $v['Multiplicador_X'] = $divisor > 0 ? round((1 + $credito * ($ii + $ipi * (1 + $ii))) / $divisor, 6) : 0.0;
        $v['Peso_Kg_Liquido_Total'] = $peso;
        $v['Peso_Kg_Liquido_Total_Fatura'] = round($do('Peso_Kg_Liquido_Unitario_Fatura') * $quantidade, 6);
        $v['Peso_Lb_Liquido_Unitario'] = round($do('Peso_Kg_Liquido_Unitario') * 2.2, 3);
        $v['Peso_Lb_Liquido_Total'] = round($v['Peso_Lb_Liquido_Unitario'] * $quantidade, 3);

        $colunas = array();
        foreach ($v as $nome => $valor) {
            $colunas['T055_' . $nome] = $valor;
        }
        return $colunas;
    }

    /**
     * @param non-empty-list<array<string, float>> $itens
     * @return array<string, float>
     */
    private static function somar(array $itens): array
    {
        $soma = array();
        foreach (array_keys($itens[0]) as $coluna) {
            // As outras colunas são por unidade ou repetem estas.
            if (preg_match('/^T055_(Valor_(Total|Base|Imposto_Importacao|IPI|PIS|COFINS|ICMS)|Peso_Kg_Liquido_Total)/', $coluna) === 1) {
                $soma[$coluna] = round(array_sum(array_column($itens, $coluna)), 6);
            }
        }
        return $soma;
    }

    private static function porUnidade(float $valor, float $quantidade, int $casas = 6): float
    {
        return $quantidade > 0 ? round($valor / $quantidade, $casas) : 0.0;
    }

    private static function n(mixed $valor): float
    {
        return is_numeric($valor) ? (float) $valor : 0.0;
    }
}
