<?php

// Relatório Movimentação sintética (rel/movimentacao; prog/rel/est/grid.php:271, C029 198): o saldo e o
// custo do estoque antes e no fim do período, as entradas e as saídas, com uma coluna por empresa.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (array $filtro, ?BancoFalso $banco = null): array {
    $banco ??= new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'movimentacao', '', 'pagina=1&' . http_build_query($filtro), permissoes: array(198), banco: $banco);
    exigir($status === 200, 'le: ' . $status);
    return array($banco->ultima(' Linhas'), $lista, $banco);
};
$periodo = '15/10/2026..30/11/2026';

[$status] = pedirJson('rel', 'movimentacao', '', 'pagina=1', permissoes: array(153));
exigir($status === 403, 'sem a C029 198 nao le');

// Sem um período com começo e fim não lê nada.
foreach (array('', '>=15/10/2026', 'xx') as $data) {
    [$sql, $lista, $banco] = $pedir(array('Periodo' => $data, 'Empresa' => 'FIXAR'));
    exigir(($lista['pedeFiltro'] ?? false) === true && $sql === '' && $banco->ultima('FROM C004') === '', "'{$data}' pede o filtro: " . $sql);
}
exigir(array_column($lista['filtros'], 'rotulo') === array('Data', 'Empresa', 'Fornecedor'), 'os filtros: ' . $texto($lista['filtros']));

$banco = (new BancoFalso())
    ->quando('FROM C004', array(array('C004_Id' => '1', 'C004_Nome_Abreviado' => 'FIXAR'), array('C004_Id' => '4', 'C004_Nome_Abreviado' => 'FIXAR & CIA')))
    ->quando(' Linhas', array(array('Ordem' => '1', 'Linha' => 'Saldo anterior', 'Empresa_1' => '1000.00', 'Empresa_4' => '50.50', 'Total' => '1050.50')));
[$sql, $lista] = $pedir(array('Periodo' => $periodo, 'Empresa' => 'fixar', 'Fornecedor' => 'acme'), $banco);
exigir(array_column($lista['colunas'], 'rotulo') === array('Estoque', 'FIXAR', 'FIXAR & CIA', 'Total'), 'uma coluna por empresa: ' . $texto($lista['colunas']));
exigir(($lista['linhas'][0]['celulas'] ?? null) === array('Saldo anterior', '1.000,00', '50,50', '1.050,50'), 'a linha: ' . $texto($lista['linhas'] ?? null));
exigir(array_column($lista['colunas'], 'total') === array(), 'somar as linhas não diz nada: ' . $texto($lista['colunas']));
exigir(str_contains($banco->ultima('FROM C004'), "C004_Nome_Abreviado LIKE '%fixar%'"), 'as empresas do filtro: ' . $banco->ultima('FROM C004'));
foreach (array(
    "'Saldo anterior'", "'Entradas'", "'Saídas'", "'Saldo final'", "'Saldo final - saldo anterior'", "'Custo anterior'", "'Custo final'", "'Custo final - custo anterior'",
    "T001_Data_Lancamento < '2026-10-15'", "T001_Data_Lancamento < '2026-12-01'", "T001_Data_Lancamento >= '2026-10-15' AND T001_Data_Lancamento < '2026-12-01'",
    'D009_C004_Id IN (1, 4)', "D024_Nome_Empresa LIKE '%acme%'",
) as $trecho) {
    exigir(str_contains($sql, $trecho), 'tem ' . $trecho . ': ' . $sql);
}
// O saldo anterior não olha o primeiro dia (o legado tira o produto que zerou nele, :383).
exigir(!str_contains($sql, "<= '2026-10-15'"), 'o anterior é de antes do período: ' . $sql);

// Nenhuma empresa com o nome: sai zerada, sem erro de SQL. Um dia só também é período.
[$sql] = $pedir(array('Periodo' => '15/10/2026', 'Empresa' => 'zzz'));
exigir(str_contains($sql, 'D009_C004_Id IN (0)') && str_contains($sql, "T001_Data_Lancamento < '2026-10-16'"), 'sem empresa: ' . $sql);

echo "ok\n";
