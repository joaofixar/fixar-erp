<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Definicao;
use Fx\Framework\Grade\Filtro;

// As fórmulas da caixa de filtro (ADR 0059), uma por linha: o tipo, o que a pessoa digita e o
// SQL esperado. Vazio = a fórmula não fecha e não filtra.
function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

Filtro::$hoje = new DateTimeImmutable('2026-12-15');

$casos = array(
    array('texto', 'parafuso', "c LIKE '%parafuso%'"),
    array('texto', 'ch pb', "c LIKE '%ch%pb%'"),
    array('texto', 'para%', "c LIKE 'para%'"),
    array('texto', '%zb', "c LIKE '%zb'"),
    array('texto', '=I90', "c = 'I90'"),
    array('texto', '!zb', "(c IS NULL OR c NOT LIKE '%zb%')"),
    array('texto', '!=I90', "(c IS NULL OR c <> 'I90')"),
    array('texto', 'a;b', "(c LIKE '%a%' OR c LIKE '%b%')"),
    array('texto', '!a;b', "((c IS NULL OR c NOT LIKE '%a%') AND (c IS NULL OR c NOT LIKE '%b%'))"),
    array('texto', '=', "(c IS NULL OR c = '')"),
    array('texto', '*vazio*', "(c IS NULL OR c = '')"),
    array('texto', '!', "(c IS NOT NULL AND c <> '')"),
    array('texto', "o'h_r", "c LIKE '%o\\'h\\_r%'"),
    array('numero', '10', 'c = 10'),
    array('numero', '>0', 'c > 0'),
    array('numero', '>=1,5', 'c >= 1.5'),
    array('numero', '<=1.234,50', 'c <= 1234.50'),
    array('numero', '!0', '(c IS NULL OR c <> 0)'),
    array('numero', '10..20', 'c BETWEEN 10 AND 20'),
    array('numero', '=', '(c IS NULL OR c = 0)'),
    array('numero', '1;2', '(c = 1 OR c = 2)'),
    array('numero', '>abc', ''),
    array('numero', '1 OR 1=1', ''),
    array('numero', '1;x', ''),
    array('data', 'hoje', "c >= '2026-12-15' AND c < '2026-12-16'"),
    array('data', '-7', "c >= '2026-12-08' AND c < '2026-12-16'"),
    array('data', '+15', "c >= '2026-12-15' AND c < '2026-12-31'"),
    array('data', 'mês', "c >= '2026-12-01' AND c < '2027-01-01'"),
    array('data', 'mês-1', "c >= '2026-11-01' AND c < '2026-12-01'"),
    array('data', 'ano', "c >= '2026-01-01' AND c < '2027-01-01'"),
    array('data', '15/12', "c >= '2026-12-15' AND c < '2026-12-16'"),
    array('data', '>01/12/2026', "c >= '2026-12-02'"),
    array('data', '<=01/12/2026', "c < '2026-12-02'"),
    array('data', '01/12..15/12', "c >= '2026-12-01' AND c < '2026-12-16'"),
    array('data', '1/12..5/12/26', "c >= '2026-12-01' AND c < '2026-12-06'"),
    array('data', '=', "(c IS NULL OR c < '0001-01-01')"),
    array('data', 'ontem;hoje', "(c >= '2026-12-14' AND c < '2026-12-15' OR c >= '2026-12-15' AND c < '2026-12-16')"),
    array('data', '32/13/2026', ''),
    array('select', 'A', "c = 'A'"),
    array('select', '!C', "(c IS NULL OR c <> 'C')"),
    array('select', 'A;P', "(c = 'A' OR c = 'P')"),
);
foreach ($casos as [$tipo, $digitado, $esperado]) {
    $sql = Filtro::clausula('c', $tipo, $digitado);
    if ($sql !== $esperado) {
        falhar("{$tipo} \"{$digitado}\": esperava [{$esperado}], veio [{$sql}]");
    }
}

// A expressão declarada pela tela entra (antes era ignorada calada); a vírgula dela é [[VIRGULA]].
$definicao = Definicao::grade(
    array(array('colunaValor' => 'D001_Id', 'colunaTitulo' => 'Id', 'chavePrimaria' => true)),
    'D001',
    '',
    array(
        "ifnull(D001_Ref[[VIRGULA]]'')" => array('titulo' => 'Referência', 'tipo' => 'texto'),
        'D001_Codigo' => array('titulo' => 'Código', 'tipo' => 'texto', 'rapida' => true),
        'D001_Descricao' => array('titulo' => 'Descrição', 'tipo' => 'texto', 'rapida' => true),
    )
);
$where = Filtro::where($definicao, array("ifnull(D001_Ref[[VIRGULA]]'')" => 'abc%'));
if ($where !== "ifnull(D001_Ref,'') LIKE 'abc%'") {
    falhar('expressão: ' . $where);
}

// A busca rápida: cada palavra em alguma das colunas rápidas.
$where = Filtro::where($definicao, array(Filtro::BUSCA => 'ch  pb'));
$esperado = "(D001_Codigo LIKE '%ch%' OR D001_Descricao LIKE '%ch%') AND (D001_Codigo LIKE '%pb%' OR D001_Descricao LIKE '%pb%')";
if ($where !== $esperado) {
    falhar('busca rápida: ' . $where);
}
if (Filtro::where($definicao, array(Filtro::BUSCA => "x' OR 1=1 --")) !== "(D001_Codigo LIKE '%x\\'%' OR D001_Descricao LIKE '%x\\'%') AND (D001_Codigo LIKE '%OR%' OR D001_Descricao LIKE '%OR%') AND (D001_Codigo LIKE '%1=1%' OR D001_Descricao LIKE '%1=1%') AND (D001_Codigo LIKE '%--%' OR D001_Descricao LIKE '%--%')") {
    falhar('busca rápida escapa: ' . Filtro::where($definicao, array(Filtro::BUSCA => "x' OR 1=1 --")));
}
if (Filtro::rapidos($definicao) !== array('D001_Codigo', 'D001_Descricao')) {
    falhar('rápidos marcados');
}

echo "ok\n";
