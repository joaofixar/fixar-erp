<?php

// Ticket 33: agregados do item da OC (est/ordemagregados), lista filha de est/ordemprodutos.
// est016GridAgregados e est016FormAgregados.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// A OC 500 e o item 81 são da empresa 3.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(
    array_keys($antes),
    static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]),
    new BancoFalso(array(array('existe' => '1'))),
)->quando('SELECT T204_T225_Id FROM T204', array(array('T204_T225_Id' => '81')))
    ->quando('SELECT T225_T224_Id FROM T225 WHERE', array(array('T225_T224_Id' => '500')));

// O item leva os agregados (est016ContentAgregados, content.php:1337-1352).
[$status, $item] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', permissoes: array(171), banco: $banco());
exigir($status === 200 && ($item['filhas'][0]['rota'] ?? '') === '/fx/est/ordens/filha/produtos/500/filha/agregados/81/' && ($item['filhas'][0]['edicao'] ?? '') === 'aoLado', 'o item leva os agregados: ' . json_encode($item['filhas'] ?? $item));

// A lista: agregados do item e da empresa (grid.php:2371-2393). Descrição, observação e valor se editam.
[$status, $lista, $b] = pedirJson('est', 'ordens', 'filha/produtos/500/filha/agregados/81', permissoes: array(171), banco: $banco());
exigir($status === 200, 'os agregados abrem: ' . $status . ' ' . json_encode($lista));
$sql = $b->ultima('LIMIT');
exigir(str_contains($sql, 'T204_T225_Id') && str_contains($sql, "'81'") && str_contains($sql, 'T224_C004_Id = 3'), 'do item e da empresa: ' . $sql);
$rotulos = array_column($lista['colunas'], 'rotulo');
foreach (array('Descrição', 'Observação', 'Valor') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'coluna ' . $rotulo . ': ' . json_encode($rotulos));
}
$editaveis = array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id');
foreach (array('T204_Descricao', 'T204_Observacao', 'T204_Valor_Unitario') as $coluna) {
    exigir(in_array($coluna, $editaveis, true), $coluna . ' se edita: ' . json_encode($editaveis));
}
[$status] = pedirJson('est', 'ordens', 'filha/produtos/500/filha/agregados/81', permissoes: array(), banco: $banco());
exigir($status === 403, 'sem a C029 171: ' . $status);
[$status] = pedirJson('est', 'ordens', 'filha/produtos/500/filha/agregados/82', permissoes: array(171), banco: $banco(array('T225_Id = 82' => array())));
exigir($status === 404, 'item de fora: ' . $status);

// Incluir grava no item da rota e totaliza o item e a OC.
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/produtos/500/filha/agregados/81/form', post: array('T204_Descricao' => 'FRETE', 'T204_Valor_Unitario' => '5,00', 'T204_Observacao' => 'coleta', 'T204_T225_Id' => '99'), envio: true, permissoes: array(171), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0] ?? '', "'81'") && !str_contains($b->passos[0] ?? '', "'99'"), 'grava no item da rota: ' . json_encode($b->passos));
exigir(in_array("CALL T225_Gravar_Totalizacao('81')", $b->passos, true) && in_array("CALL T224_Gravar_Totalizacao_3('500')", $b->passos, true), 'totaliza item e OC: ' . json_encode($b->passos));

// O valor na célula grava e totaliza.
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/produtos/500/filha/agregados/81/celula', post: array('chave' => '4', 'campo' => 'T204_Valor_Unitario', 'valor' => '8,00'), envio: true, permissoes: array(171), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'T204_Valor_Unitario') && in_array("CALL T225_Gravar_Totalizacao('81')", $b->passos, true), 'a celula grava e totaliza: ' . json_encode($resposta) . ' ' . json_encode($b->passos));

// Excluir totaliza de novo.
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/produtos/500/filha/agregados/81/comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: array(171), banco: $banco(array(
    'SELECT * FROM T204 WHERE' => array(array('T204_Id' => '4', 'T204_T225_Id' => '81')),
)));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'DELETE FROM T204') && str_contains($passos, "CALL T225_Gravar_Totalizacao('81')") && str_contains($passos, "CALL T224_Gravar_Totalizacao_3('500')"), 'exclui e totaliza: ' . json_encode($resposta) . ' ' . $passos);

echo "ok\n";
