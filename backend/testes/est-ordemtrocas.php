<?php

// Ticket 32: trocas da OC (est/ordemtrocas), lista filha da ficha de est/ordens.
// est016gridTrocas, est016formTrocas e EST016::incluirProdutoTroca.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// A OC 500 é da empresa 3. A resposta de base diz que o registro existe.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(
    array_keys($antes),
    static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]),
    new BancoFalso(array(array('existe' => '1'))),
)->quando('SELECT T222_T224_Id FROM T222', array(array('T222_T224_Id' => '500')));

// A ficha da OC leva as trocas ao lado, sem tirar produtos e serviços.
[$status, $ficha] = pedirJson('est', 'ordens', 'form', 'acaoId=500', permissoes: array(171), banco: $banco());
$filhas = array();
foreach ($ficha['filhas'] ?? array() as $filha) {
    $filhas[$filha['id'] ?? ''] = $filha;
}
exigir($status === 200 && ($filhas['produtos']['rota'] ?? '') === '/fx/est/ordens/filha/produtos/500/', 'os produtos continuam: ' . json_encode($ficha['filhas'] ?? $ficha));
exigir(($filhas['servicos']['rota'] ?? '') === '/fx/est/ordens/filha/servicos/500/', 'os servicos continuam: ' . json_encode($filhas));
exigir(($filhas['trocas']['rota'] ?? '') === '/fx/est/ordens/filha/trocas/500/' && ($filhas['trocas']['edicao'] ?? '') === 'aoLado', 'as trocas ao lado: ' . json_encode($filhas));

// A lista: trocas da OC e da empresa (grid.php:1514-1548). Quantidade, preço, operação e observação se editam.
[$status, $lista, $b] = pedirJson('est', 'ordens', 'filha/trocas/500', permissoes: array(171), banco: $banco());
exigir($status === 200, 'as trocas abrem: ' . $status . ' ' . json_encode($lista));
$sql = $b->ultima('LIMIT');
exigir(str_contains($sql, 'T222_T224_Id') && str_contains($sql, "'500'") && str_contains($sql, 'T224_C004_Id = 3'), 'da OC e da empresa: ' . $sql);
$rotulos = array_column($lista['colunas'], 'rotulo');
foreach (array('Produto', 'Marca', 'Qtde', 'Preço Unitário', 'Preço Total', 'Operação', 'Observação') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'coluna ' . $rotulo . ': ' . json_encode($rotulos));
}
$editaveis = array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id');
foreach (array('T222_Quantidade', 'T222_Valor_Preco_Unitario', 'T222_Operacao', 'T222_Observacao') as $coluna) {
    exigir(in_array($coluna, $editaveis, true), $coluna . ' se edita: ' . json_encode($editaveis));
}
[$status] = pedirJson('est', 'ordens', 'filha/trocas/500', permissoes: array(), banco: $banco());
exigir($status === 403, 'sem a C029 171: ' . $status);

// Escolher o produto preenche marca, descrição e o preço de tabela (form_func-js.php:80-84).
[, $calculo] = pedirJson('est', 'ordens', 'filha/trocas/500/form/calcular', post: array('campo' => 'T222_D009_Id', 'T222_D009_Id' => '900'), envio: true, permissoes: array(171), banco: $banco(array(
    'D041_Valor_Base' => array(array('D082_Marca' => 'FIXAR', 'D001_Descricao_Produto' => 'PARAFUSO', 'D041_Valor_Base' => '9.5')),
)));
exigir(($calculo['valores'] ?? array()) === array('fx_Marca' => 'FIXAR', 'fx_Descricao' => 'PARAFUSO', 'T222_Valor_Preco_Unitario' => '9,50'), 'o produto preenche: ' . json_encode($calculo));

// Incluir (EST016::incluirProdutoTroca, EST016.php:2528-2565): na OC da rota, com a empresa, e a OC totaliza.
$troca = array('T222_D009_Id' => '900', 'T222_Quantidade' => '2,000', 'T222_Valor_Preco_Unitario' => '10,00', 'T222_Operacao' => 'T', 'T222_Observacao' => 'usada', 'T222_T224_Id' => '99');
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/trocas/500/form', post: $troca, envio: true, permissoes: array(171), banco: $banco());
exigir(($resposta['ok'] ?? false) === true, 'inclui a troca: ' . json_encode($resposta));
exigir(str_starts_with($b->passos[0] ?? '', 'INSERT INTO T222 ') && str_contains($b->passos[0], "'500'") && !str_contains($b->passos[0], "'99'"), 'na OC da rota: ' . ($b->passos[0] ?? ''));
exigir(in_array('UPDATE T222 SET T222_C004_Id = 3 WHERE T222_Id = 1', $b->passos, true) && in_array("CALL T224_Gravar_Totalizacao_3('500')", $b->passos, true), 'empresa e totalizacao: ' . json_encode($b->passos));
[, $resposta] = pedirJson('est', 'ordens', 'filha/trocas/500/form', post: array('T222_D009_Id' => '') + $troca, envio: true, permissoes: array(171), banco: $banco());
exigir(isset($resposta['erros']['T222_D009_Id']), 'troca sem produto (EST016.php:2539): ' . json_encode($resposta));

// A quantidade na célula grava e totaliza.
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/trocas/500/celula', post: array('chave' => '7', 'campo' => 'T222_Quantidade', 'valor' => '3'), envio: true, permissoes: array(171), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'T222_Quantidade') && in_array("CALL T224_Gravar_Totalizacao_3('500')", $b->passos, true), 'a celula grava e totaliza: ' . json_encode($resposta) . ' ' . json_encode($b->passos));

// Excluir totaliza a OC (gExcluirLinha).
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/trocas/500/comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(171), banco: $banco(array(
    'SELECT * FROM T222 WHERE' => array(array('T222_Id' => '7', 'T222_T224_Id' => '500')),
)));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'DELETE FROM T222') && str_contains($passos, "CALL T224_Gravar_Totalizacao_3('500')"), 'exclui e totaliza: ' . json_encode($resposta) . ' ' . $passos);

echo "ok\n";
