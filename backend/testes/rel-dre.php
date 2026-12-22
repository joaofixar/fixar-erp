<?php

// Relatório DRE por caixas e bancos (rel/dre; prog/rel/fin/grid.php:331, C029 198): as linhas da DRE
// com uma coluna por empresa, e os lançamentos que as formam por conta e um a um.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$periodo = '01/11/2026..30/11/2026';

[$status] = pedirJson('rel', 'dre', '', 'pagina=1', permissoes: array(162));
exigir($status === 403, 'sem a C029 198 nao le');

// Sem período não consulta nem as empresas.
$banco = new BancoFalso();
[$status, $lista] = pedirJson('rel', 'dre', '', 'pagina=1&Empresa=FIXAR', permissoes: array(198), banco: $banco);
exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && $banco->ultima(' Linhas') === '' && $banco->ultima('FROM C004') === '', 'sem período pede o filtro');
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('DRE', 'Por conta', 'Lançamentos'), 'as abas: ' . $texto($lista['abas'] ?? null));
exigir(array_column($lista['filtros'], 'rotulo') === array('Data', 'Empresa', 'Cliente'), 'os filtros: ' . $texto($lista['filtros']));

$banco = (new BancoFalso())
    ->quando('FROM C004', array(array('C004_Id' => '1', 'C004_Nome_Abreviado' => 'FIXAR'), array('C004_Id' => '4', 'C004_Nome_Abreviado' => 'FIXAR & CIA')))
    ->quando(' Linhas', array(array('Ordem' => '1', 'Linha' => '(+) Receita bruta', 'Empresa_1' => '1000.00', 'Empresa_4' => '50.50', 'Total' => '1050.50')));
[, $lista] = pedirJson('rel', 'dre', '', 'pagina=1&' . http_build_query(array('Periodo' => $periodo, 'Empresa' => 'fixar', 'Cliente' => 'acme')), permissoes: array(198), banco: $banco);
$sql = $banco->ultima(' Linhas');
exigir(array_column($lista['colunas'], 'rotulo') === array('D.R.E.', 'FIXAR', 'FIXAR & CIA', 'Total'), 'uma coluna por empresa: ' . $texto($lista['colunas']));
exigir(($lista['linhas'][0]['celulas'] ?? null) === array('(+) Receita bruta', '1.000,00', '50,50', '1.050,50'), 'a linha: ' . $texto($lista['linhas'] ?? null));
exigir(array_column($lista['colunas'], 'total') === array(), 'somar as linhas da DRE não diz nada: ' . $texto($lista['colunas']));
exigir(str_contains($banco->ultima('FROM C004'), "C004_Nome_Abreviado LIKE '%fixar%'"), 'as empresas do filtro: ' . $banco->ultima('FROM C004'));
foreach (array("T019_Data_Lancamento >= '2026-11-01' AND T019_Data_Lancamento < '2026-12-01'", "IFNULL(T019_Flag_Excluido, 'N') <> 'S'", 'T019_C004_Id IN (1, 4)', "D024_Nome_Empresa LIKE '%acme%'") as $trecho) {
    exigir(str_contains($sql, $trecho), 'a DRE tem ' . $trecho . ': ' . $sql);
}

// Nenhuma empresa com o nome: a DRE sai zerada, sem erro de SQL.
$banco = new BancoFalso();
[$status, $lista] = pedirJson('rel', 'dre', '', 'pagina=1&' . http_build_query(array('Periodo' => $periodo, 'Empresa' => 'zzz')), permissoes: array(198), banco: $banco);
exigir($status === 200 && str_contains($banco->ultima(' Linhas'), 'T019_C004_Id IN (0)'), 'sem empresa: ' . $banco->ultima(' Linhas'));

foreach (array('contas' => array('Linha', 'Conta', 'Empresa', 'Valor'), 'lancamentos' => array('Data', 'Linha', 'Conta', 'Empresa', 'Cliente', 'Referente', 'Complemento', 'Valor')) as $aba => $colunas) {
    $banco = new BancoFalso();
    [, $lista] = pedirJson('rel', 'dre', 'lista/' . $aba, 'pagina=1', permissoes: array(198), banco: $banco);
    exigir(($lista['pedeFiltro'] ?? false) === true, $aba . ' pede filtro');
    [, $lista] = pedirJson('rel', 'dre', 'lista/' . $aba, 'pagina=1&' . http_build_query(array('T019_Data_Lancamento' => $periodo, 'D014_Grupo_DRE' => '2')), permissoes: array(198), banco: $banco);
    $sql = $banco->ultima('FROM T019');
    exigir(array_column($lista['colunas'], 'rotulo') === $colunas && array_column($lista['filtros'], 'rotulo') === array('Data', 'Linha', 'Empresa', 'Cliente', 'Conta'), $aba . ': ' . $texto($lista));
    exigir(str_contains($sql, "D014_Grupo_DRE = '2'") && str_contains($sql, "IFNULL(T019_Flag_Excluido, 'N') <> 'S'") && str_contains($sql, "T019_Data_Lancamento >= '2026-11-01'"), $aba . ' filtra: ' . $sql);
}

echo "ok\n";
