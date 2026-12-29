<?php

// O custo nacionalizado da D.I. (backend/dominio/Comex/CustoDaImportacao). O esperado de
// dados/custo-da-importacao.json saiu da rotina T055_Gravar_Totalizacao do Hardness, rodada na Base
// local com estas mesmas D.I., itens e despesas (gravados e desfeitos numa transação).
// Só o preço da nota difere: a rotina soma o custo duas vezes, e o esperado já o desconta uma vez (ADR 0073).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Comex\CustoDaImportacao;

$casos = array_column(json_decode((string) file_get_contents(__DIR__ . '/dados/custo-da-importacao.json'), true), null, 'nome');
exigir(count($casos) === 19, 'as D.I. fixas');

foreach ($casos as $nome => $caso) {
    $r = CustoDaImportacao::calcular($caso['di'], $caso['itens'], $caso['despesas']);
    exigir(is_array($r), $nome . ': ' . (is_string($r) ? $r : ''));
    foreach ($caso['esperado'] as $i => $esperado) {
        $item = $r['itens'][$caso['itens'][$i]['T055_Id']];
        foreach ($esperado as $coluna => $valor) {
            // A folga cobre as quatro casas em que o Hardness acumula as despesas aduaneiras e acessórias.
            exigir(isset($item[$coluna]) && abs($item[$coluna] - $valor) < 0.0002, $nome . ', item ' . ($i + 1) . ', ' . $coluna . ': ' . $valor . ' no Hardness, ' . ($item[$coluna] ?? 'nada') . ' aqui');
        }
    }
}

$calcular = static function (string $caso, array $di = array(), array $item = array(), array $despesa = array()) use ($casos): array|string {
    $c = $casos[$caso];
    $c['itens'][1] = $item + $c['itens'][1];
    if ($c['despesas'] !== array()) {
        $c['despesas'][0] = $despesa + $c['despesas'][0];
    }
    return CustoDaImportacao::calcular($di + $c['di'], $c['itens'], $c['despesas']);
};
$soma = static fn (array $r, string $coluna): float => round(array_sum(array_column($r['itens'], $coluna)), 6);

// A soma dos itens fecha com o total, em toda base e todo tipo de rateio, com valor que não divide certo.
foreach (array('1', '2', '3') as $base) {
    foreach (array('custo', 'peso') as $tipo) {
        $r = $calcular('rateio base ' . $base . ' por ' . $tipo, despesa: array('T168_Valor' => '100.0100'));
        exigir($soma($r, 'T055_Valor_Total_Despesas') === 100.01, 'base ' . $base . ' por ' . $tipo . ' fecha');
        exigir(round(array_sum($r['rateios'][0]['itens']), 6) === 100.01, 'o rateio devolvido fecha');
    }
}
// O AFRMM fecha nos centavos em que a coluna guarda: o Hardness soma 417,34.
$r = $calcular('modelo 1 com THC pelo custo', array('T075_Valor_AFRMM' => '417.3300'));
exigir($soma($r, 'T055_Valor_Total_AFRMM') === 417.33, 'AFRMM fecha nos centavos');
// Item sem frete recebe a despesa por peso e entra no divisor: o Hardness rateia 1.609,31 de 1.000.
$r = $calcular('rateio base 1 por peso', item: array('T055_Flag_Frete' => 'N'));
exigir($soma($r, 'T055_Valor_Total_Despesas') === 1000.0, 'item sem frete não infla a despesa por peso');
$r = $calcular('modelo 1 com item sem frete');
exigir($r['itens'][2]['T055_Valor_Total_Frete'] === 0.0 && $soma($r, 'T055_Valor_Total_Frete') === round(850 * 5.4321, 6), 'o frete fica com os outros itens');
// O VMLE digitado diferente da soma dos itens não deixa despesa de fora.
$r = $calcular('rateio base 1 por custo', array('T075_Valor_VMLE' => '8000.00'));
exigir($soma($r, 'T055_Valor_Total_Despesas') === 1000.0, 'o divisor é a soma dos itens');

// O preço da nota conta o custo uma vez, na base do II: 13.308,645 + 1.916,44488 + 279,481545 + 1.284,284243.
$preco = $calcular('rateio base 1 por custo')['itens'][1];
exigir(abs($preco['T055_Valor_Total_Preco_Nota_Fiscal'] - 16788.855668) < 0.00001 && abs($preco['T055_Valor_Preco_Unitario_Nota_Fiscal'] - 23.98408) < 0.00001,
    'o custo entra uma vez no preço: ' . json_encode($preco));

// Cada despesa entra pela cotação dela.
$em = static fn (string $cotacao): float => $calcular('rateio base 1 por custo', despesa: array('T168_Flag_ME' => 'S', 'T168_Cotacao_ME' => $cotacao))['totais']['T055_Valor_Total_Custo_Final'];
exigir(round($em('6.0000') - $em('5.0000'), 2) === 1000.0, 'a cotação da despesa entra no custo');

// Alíquota quebrada: o Hardness arredonda 19,5% para 20% (4.417,016 no item 1).
$r = $calcular('despesa soma em Custo', item: array('T055_Aliquota_ICMS' => '19.50'))['itens'][2];
exigir(abs($r['T055_Valor_ICMS'] - $r['T055_Valor_Base_ICMS_Normal'] * 0.195) < 0.000001, 'ICMS de 19,5% inteiro');

// Adições e totais somam os itens.
$r = $calcular('modelo 2 com todas as despesas');
exigir(array_map('strval', array_keys($r['adicoes'])) === array('001', '002'), 'uma linha por adição');
exigir(abs($r['adicoes']['001']['T055_Valor_Imposto_Importacao'] + $r['adicoes']['002']['T055_Valor_Imposto_Importacao'] - $r['totais']['T055_Valor_Imposto_Importacao']) < 0.00001, 'as adições somam o total');

// Recusas, sem calcular pela metade.
$recusas = array(
    'modelo' => array($calcular('rateio base 1 por custo', array('T075_Modelo_Calculos' => '3')), 'modelo de cálculo'),
    'cotação da D.I.' => array($calcular('rateio base 1 por custo', array('T075_Cotacao_ME' => '0')), 'cotação da D.I.'),
    'sem itens' => array(CustoDaImportacao::calcular($casos['rateio base 1 por custo']['di'], array(), array()), 'itens'),
    'item manual' => array($calcular('rateio base 1 por custo', item: array('T055_Flag_Calculo_Manual' => 'S')), 'manual'),
    'sem base' => array($calcular('rateio base 1 por custo', despesa: array('T168_Flag_Base_Rateio' => '0')), 'base de rateio'),
    'sem cotação' => array($calcular('rateio base 1 por custo', despesa: array('T168_Flag_ME' => 'S')), 'cotação da despesa'),
    'fórmula no modelo 1' => array($calcular('modelo 1 com THC pelo custo', despesa: array('T168_Flag_Tipo' => 'F')), 'fórmula'),
    'item negativo' => array($calcular('rateio base 2 por custo', item: array('T055_Valor_Custo_Unitario' => '-8')), 'negativo'),
    'ICMS sem alíquota' => array($calcular('rateio base 1 por custo', item: array('T055_Aliquota_ICMS' => null)), 'alíquota de ICMS'),
    'fórmula' => array($calcular('rateio base 1 por custo', despesa: array('T168_Flag_Tipo' => 'F')), 'fórmula'),
);
foreach ($recusas as $nome => [$resposta, $trecho]) {
    exigir(is_string($resposta) && str_contains($resposta, $trecho), 'recusa ' . $nome);
}
$c = $casos['rateio base 1 por peso'];
$semPeso = array_map(static fn (array $i): array => array('T055_Peso_Kg_Liquido_Unitario' => '0') + $i, $c['itens']);
exigir(str_contains((string) CustoDaImportacao::calcular($c['di'], $semPeso, $c['despesas']), 'peso'), 'recusa ratear por peso sem peso');
// Modelo 1 com nenhum item marcado para frete: o frete não entra, como no Hardness, e o resto calcula.
$c = $casos['modelo 1 com THC pelo custo'];
$semFrete = array_map(static fn (array $i): array => array('T055_Flag_Frete' => 'N') + $i, $c['itens']);
$r = CustoDaImportacao::calcular($c['di'], $semFrete, $c['despesas']);
exigir(is_array($r) && $soma($r, 'T055_Valor_Total_Frete') === 0.0 && $r['totais']['T055_Valor_Total_THC'] === 1320.45, 'nenhum item com frete');
// Despesa em moeda estrangeira ainda sem valor não pede cotação.
exigir(is_array($calcular('rateio base 1 por custo', despesa: array('T168_Flag_ME' => 'S', 'T168_Valor' => '0'))), 'despesa zerada sem cotação');
// Confirmado, o valor pago vale mesmo na despesa por fórmula ou sem cotação.
$r = $calcular('rateio base 1 por custo', despesa: array('T168_Flag_Tipo' => 'F', 'T168_Flag_ME' => 'S', 'T168_Valor_Confirmado' => '250.0000'));
exigir(is_array($r) && $soma($r, 'T055_Valor_Total_Despesas') === 250.0, 'o valor confirmado manda');

echo "ok\n";
