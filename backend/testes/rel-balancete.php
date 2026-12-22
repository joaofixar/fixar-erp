<?php

// Relatório Balancete (rel/balancete; prog/rel/fin/grid.php:988, C029 162): entradas, saídas e total
// por conta, grupo e tipo, do realizado (lançamentos) e do a realizar (títulos em aberto).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$periodo = static fn (string $campo): string => 'pagina=1&' . http_build_query(array($campo => '01/11/2026..30/11/2026'));

[$status] = pedirJson('rel', 'balancete', '', 'pagina=1', permissoes: array(227));
exigir($status === 403, 'sem a C029 162 nao le');

// Sem filtro não consulta: a leitura é da base inteira.
$banco = new BancoFalso();
[$status, $lista] = pedirJson('rel', 'balancete', '', 'pagina=1', permissoes: array(162), banco: $banco);
exigir($status === 200 && $banco->ultima('FROM T019') === '', 'sem filtro não lê: ' . $banco->ultima('FROM T019'));
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Realizado', 'Realizado por grupo', 'Realizado por tipo', 'A realizar', 'A realizar por grupo', 'A realizar por tipo', 'Inadimplência'), 'as abas: ' . $texto($lista['abas'] ?? null));
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Data', 'Empresa'), 'os filtros: ' . $texto($lista['filtros'] ?? null));

// Realizado: os lançamentos do período, sem o excluído, com o percentual da conta no grupo.
$banco = (new BancoFalso())
    ->quando('fx_totais', array(array('1000.00', '250.00', '750.00')))
    ->quando('LIMIT', array(array('Chave' => '12', 'Tipo' => '01-RECEITAS', 'Grupo' => 'VENDAS', 'Conta' => 'BOLETO', 'Entradas' => '1000.00', 'Saidas' => '250.00', 'Total' => '750.00', 'Percentual' => '75.000000')));
[, $lista] = pedirJson('rel', 'balancete', '', $periodo('T019_Data_Lancamento'), permissoes: array(162), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir(array_column($lista['colunas'], 'rotulo') === array('Tipo', 'Grupo', 'Conta', 'Entradas', 'Saídas', 'Total', '% do grupo'), 'as colunas: ' . $texto($lista['colunas']));
exigir(($lista['linhas'][0]['celulas'] ?? null) === array('01-RECEITAS', 'VENDAS', 'BOLETO', '1.000,00', '250,00', '750,00', '75,00'), 'a conta: ' . $texto($lista['linhas'] ?? null));
exigir(array_column($lista['colunas'], 'total', 'rotulo') === array('Entradas' => '1.000,00', 'Saídas' => '250,00', 'Total' => '750,00'), 'o rodapé: ' . $texto($lista['colunas']));
foreach (array("T019_Data_Lancamento >= '2026-11-01' AND T019_Data_Lancamento < '2026-12-01'", "IFNULL(T019_Flag_Excluido, 'N') <> 'S'", "D032_Flag_Ativo = 'S'", 'GROUP BY D014_Id') as $trecho) {
    exigir(str_contains($sql, $trecho), 'o realizado tem ' . $trecho . ': ' . $sql);
}
exigir(!str_contains($sql, 'T019_C004_Id ='), 'sem escolher, soma todas as empresas, como o legado: ' . $sql);

$banco = new BancoFalso();
pedirJson('rel', 'balancete', '', 'pagina=1&' . http_build_query(array('T019_C004_Id' => '3')), permissoes: array(162), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), "T019_C004_Id = '3'"), 'a empresa atual: ' . $banco->ultima('LIMIT'));

// A realizar: títulos em aberto a receber e a pagar, pelo vencimento, sem cancelado nem agrupado.
$banco = new BancoFalso();
[, $lista] = pedirJson('rel', 'balancete', 'lista/realizar', $periodo('Titulo.Vencimento'), permissoes: array(162), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Vencimento', 'Empresa'), 'os filtros do a realizar: ' . $texto($lista['filtros'] ?? null));
foreach (array('FROM T002', 'UNION ALL', 'FROM T015', 'T002_Data_Recebimento IS NULL', 'T015_Data_Pagamento IS NULL', 'T002_T002_Id_Agrupado <= 0', 'T015_T015_Id_Agrupado <= 0', "T002_Flag_Cancelada, 'N') <> 'S'", "T015_Flag_Cancelada, 'N') <> 'S'", "Titulo.Vencimento >= '2026-11-01'") as $trecho) {
    exigir(str_contains($sql, $trecho), 'o a realizar tem ' . $trecho . ': ' . $sql);
}

// Os níveis: o grupo tem o percentual no tipo; o tipo, nenhum.
foreach (array('grupo' => 'T019_Data_Lancamento', 'realizarGrupo' => 'Titulo.Vencimento') as $aba => $campo) {
    $banco = new BancoFalso();
    [, $lista] = pedirJson('rel', 'balancete', 'lista/' . $aba, $periodo($campo), permissoes: array(162), banco: $banco);
    exigir(array_column($lista['colunas'], 'rotulo') === array('Tipo', 'Grupo', 'Entradas', 'Saídas', 'Total', '% do tipo') && str_contains($banco->ultima('LIMIT'), 'GROUP BY D032_Id'), $aba . ': ' . $banco->ultima('LIMIT'));
}
foreach (array('tipo' => 'T019_Data_Lancamento', 'realizarTipo' => 'Titulo.Vencimento') as $aba => $campo) {
    $banco = new BancoFalso();
    [, $lista] = pedirJson('rel', 'balancete', 'lista/' . $aba, $periodo($campo), permissoes: array(162), banco: $banco);
    exigir(array_column($lista['colunas'], 'rotulo') === array('Tipo', 'Entradas', 'Saídas', 'Total') && str_contains($banco->ultima('LIMIT'), 'GROUP BY D032_Tipo'), $aba . ': ' . $banco->ultima('LIMIT'));
}

echo "ok\n";
