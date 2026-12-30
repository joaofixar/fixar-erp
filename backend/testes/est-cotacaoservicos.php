<?php

// Serviços, trocas e agregados da cotação, ticket 17 parte 3: est/cotacaoservicos e est/cotacaotrocas
// (filhas de est/cotacoes) e est/cotacaoagregados (filha do item, est/cotacaoprodutos).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// A cotação 700 e o item 81 são da empresa 3; a resposta de base diz que existem e são dela.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T223_T218_Id FROM T223', array(array('T223_T218_Id' => '700')))
    ->quando('SELECT T222_T218_Id FROM T222', array(array('T222_T218_Id' => '700')))
    ->quando('SELECT T202_T219_Id FROM T202', array(array('T202_T219_Id' => '81')))
    ->quando('SELECT T219_T218_Id FROM T219', array(array('T219_T218_Id' => '700')));

// A ficha da cotação leva produtos, serviços, trocas e parcelas (ticket 18).
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $banco());
exigir($status === 200 && array_column($ficha['filhas'] ?? array(), 'rota', 'id') === array(
    'produtos' => '/fx/est/cotacoes/filha/produtos/700/',
    'servicos' => '/fx/est/cotacoes/filha/servicos/700/',
    'trocas' => '/fx/est/cotacoes/filha/trocas/700/',
    'parcelas' => '/fx/est/cotacoes/filha/parcelas/700/',
    'documentos' => '/fx/est/cotacoes/filha/documentos/700/',
    'grupo' => '/fx/est/cotacoes/filha/grupo/700/',
), 'as filhas da cotacao: ' . json_encode($ficha['filhas'] ?? $ficha));

// Serviços (est015GridServicos, grid.php:925-1009): da cotação e da empresa, com a quantidade confirmada editável.
[$status, $lista, $b] = pedirJson('est', 'cotacoes', 'filha/servicos/700', permissoes: array(170), banco: $banco());
exigir($status === 200, 'os servicos abrem: ' . $status . ' ' . json_encode($lista));
$sql = $b->ultima('LIMIT');
exigir(str_contains($sql, 'T223_T218_Id') && str_contains($sql, "'700'") && str_contains($sql, 'T218_C004_Id = 3'), 'servicos da cotacao e da empresa: ' . $sql);
exigir(array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id') === array('T223_Quantidade_Confirmada'), 'a quantidade confirmada se edita: ' . json_encode($lista['colunas']));
[$status] = pedirJson('est', 'cotacoes', 'filha/servicos/700', permissoes: array(), banco: $banco());
exigir($status === 403, 'servicos sem a C029 170: ' . $status);

// Escolher o serviço do cadastro preenche o resto (atualizarCamposServicos, ven001/form_func-ajax.php:252).
[, $calculo] = pedirJson('est', 'cotacoes', 'filha/servicos/700/form/calcular', post: array('campo' => 'T223_D112_Id', 'T223_D112_Id' => '4'), envio: true, permissoes: array(170),
    banco: $banco(array('FROM D112 WHERE D112_Id = 4' => array(array('D112_Titulo' => 'REVISAO', 'D112_Descricao' => 'Revisao geral', 'D112_Tempo_Estimado' => '01:30:00', 'D112_Valor_Unitario' => '150', 'D112_D110_Id' => '2')))));
exigir(($calculo['valores'] ?? array()) === array('T223_Titulo' => 'REVISAO', 'T223_Descricao' => 'Revisao geral', 'T223_Tempo_Estimado' => '01:30:00', 'T223_Valor_Unitario' => '150,00', 'T223_D110_Id' => '2'), 'o servico preenche: ' . json_encode($calculo));

// Incluir o serviço (EST015::insereServico): o total e a cotação totalizada.
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/servicos/700/form', post: array('T223_Titulo' => 'REVISAO', 'T223_Valor_Unitario' => '150,00', 'T223_Quantidade_Confirmada' => '1'), envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['ok'] ?? false) === true, 'inclui o servico: ' . json_encode($resposta));
exigir(str_starts_with($b->passos[0] ?? '', 'INSERT INTO T223 ') && str_contains($b->passos[0], "'700'"), 'na cotacao da rota: ' . ($b->passos[0] ?? ''));
exigir(in_array('UPDATE T223 SET T223_Valor_Total = (T223_Valor_Unitario*T223_Quantidade) WHERE T223_Id = 1', $b->passos, true) && in_array("CALL T218_Gravar_Totalizacao_3('700')", $b->passos, true), 'total e totalizacao: ' . json_encode($b->passos));
[, $resposta] = pedirJson('est', 'cotacoes', 'filha/servicos/700/form', post: array('T223_Titulo' => ''), envio: true, permissoes: array(170), banco: $banco());
exigir(isset($resposta['erros']['T223_Titulo']), 'servico sem titulo: ' . json_encode($resposta));

// A quantidade confirmada na célula grava pelo mesmo caminho e refaz o total.
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/servicos/700/celula', post: array('chave' => '9', 'campo' => 'T223_Quantidade_Confirmada', 'valor' => '2'), envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'T223_Quantidade_Confirmada') && in_array("CALL T218_Gravar_Totalizacao_3('700')", $b->passos, true), 'a celula grava e totaliza: ' . json_encode($resposta) . ' ' . json_encode($b->passos));

// Trocas (EST015::incluirProdutoTroca, EST015.php:2687-2725).
[$status, $lista, $b] = pedirJson('est', 'cotacoes', 'filha/trocas/700', permissoes: array(170), banco: $banco());
exigir($status === 200 && str_contains($b->ultima('LIMIT'), 'T222_T218_Id') && str_contains($b->ultima('LIMIT'), 'T218_C004_Id = 3'), 'as trocas da cotacao: ' . $b->ultima('LIMIT'));
$troca = array('T222_D009_Id' => '900', 'T222_Quantidade' => '2,00', 'T222_Valor_Preco_Unitario' => '10,00', 'T222_Operacao' => 'T');
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/trocas/700/form', post: $troca, envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['ok'] ?? false) === true, 'inclui a troca: ' . json_encode($resposta));
exigir(in_array('UPDATE T222 SET T222_C004_Id = 3 WHERE T222_Id = 1', $b->passos, true) && in_array("CALL T218_Gravar_Totalizacao_3('700')", $b->passos, true), 'empresa e totalizacao da troca: ' . json_encode($b->passos));
[, $resposta] = pedirJson('est', 'cotacoes', 'filha/trocas/700/form', post: array('T222_D009_Id' => '') + $troca, envio: true, permissoes: array(170), banco: $banco());
exigir(isset($resposta['erros']['T222_D009_Id']), 'troca sem produto (EST015.php:2698): ' . json_encode($resposta));
[, $calculo] = pedirJson('est', 'cotacoes', 'filha/trocas/700/form/calcular', post: array('campo' => 'T222_D009_Id', 'T222_D009_Id' => '900'), envio: true, permissoes: array(170), banco: $banco(array('SELECT D082_Marca FROM D009' => array(array('D082_Marca' => 'FIXAR')))));
exigir(($calculo['valores']['fx_Marca'] ?? '') === 'FIXAR', 'a marca da troca: ' . json_encode($calculo));

// Agregados: filha do item, que é filha da cotação (Tela\Filha repassa filhas()).
[$status, $item] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form', 'acaoId=81', permissoes: array(170), banco: $banco());
exigir($status === 200 && ($item['filhas'][0]['rota'] ?? '') === '/fx/est/cotacoes/filha/produtos/700/filha/agregados/81/', 'o item leva os agregados: ' . json_encode($item['filhas'] ?? $item));
[$status, $lista, $b] = pedirJson('est', 'cotacoes', 'filha/produtos/700/filha/agregados/81', permissoes: array(170), banco: $banco());
exigir($status === 200 && str_contains($b->ultima('LIMIT'), 'T202_T219_Id') && str_contains($b->ultima('LIMIT'), "'81'") && str_contains($b->ultima('LIMIT'), 'T218_C004_Id = 3'), 'os agregados do item: ' . $status . ' ' . $b->ultima('LIMIT'));
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/produtos/700/filha/agregados/81/form', post: array('T202_Descricao' => 'FRETE', 'T202_Valor_Unitario' => '5,00', 'T202_T219_Id' => '99'), envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0] ?? '', "'81'") && !str_contains($b->passos[0] ?? '', "'99'"), 'o agregado grava no item da rota: ' . json_encode($b->passos));
exigir(in_array(Fx\Prog\Est\Cotacaoprodutos\Itens::totalizar('81'), $b->passos, true) && in_array("CALL T218_Gravar_Totalizacao_3('700')", $b->passos, true), 'agregado totaliza item e cotacao: ' . json_encode($b->passos));
// O item que não é da empresa (ou da cotação) não abre os agregados.
[$status] = pedirJson('est', 'cotacoes', 'filha/produtos/700/filha/agregados/82', permissoes: array(170), banco: $banco(array('T219_Id = 82' => array())));
exigir($status === 404, 'item de fora: ' . $status);

echo "ok\n";
