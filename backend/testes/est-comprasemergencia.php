<?php

// Cotação e Compras Emergência do S.R.M. (est/cotacaoemergencia e est/comprasemergencia), só leitura:
// as abas do srm001TabComprasEstoque com a C029 95, cada uma ligada pela sua chave da C031
// (src/hardness3/prog/srm/srm001/tab.php:131-138). As grades são do est009 (src/hardness3/prog/est/est009/grid.php).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$cotacao = array('C031' => array('desabilitarCotacaoEmergencia' => 'N'));
$compras = array('C031' => array('desabilitarCompraEmergencia' => 'N'));
$ambas = array('C031' => array('desabilitarCotacaoEmergencia' => 'N', 'desabilitarCompraEmergencia' => 'N'));

[$status] = pedirJson('est', 'cotacaoemergencia', '', 'pagina=1', permissoes: array(), hardness: $cotacao);
exigir($status === 403, 'sem a C029 95 nao le a cotacao: ' . $status);
[$status] = pedirJson('est', 'comprasemergencia', '', 'pagina=1', permissoes: array(), hardness: $compras);
exigir($status === 403, 'sem a C029 95 nao le as compras: ' . $status);
// O legado só monta a aba com a chave em 'N' (tab.php:132 e 135): sem ela, a tela não existe.
[$status] = pedirJson('est', 'cotacaoemergencia', '', 'pagina=1', permissoes: array(95), hardness: $compras);
exigir($status === 404, 'cotacao desabilitada: ' . $status);
[$status] = pedirJson('est', 'comprasemergencia', '', 'pagina=1', permissoes: array(95), hardness: array('C031' => array('desabilitarCompraEmergencia' => 'S')));
exigir($status === 404, 'compras desabilitada: ' . $status);

// Cotação Emergência: os itens de orçamento pendente marcados para comprar (est009GridCotacaoEmergencia, grid.php:1096-1479).
$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T004', array(array('T004_Id' => '400', 'T004_Codigo_Produto' => 'P1')));
[$status, $lista] = pedirJson('est', 'cotacaoemergencia', '', 'pagina=1', permissoes: array(95), banco: $banco, hardness: $cotacao);
exigir($status === 200, 'a cotacao abre: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array(
    'Data', 'Vendedor', 'Código', 'Descrição', 'Marca', 'Qtde', 'Falta', 'Cotar', 'Estq. físico', 'Estq. líquido', 'Estq. loja', 'OC',
    'Estq. fora', 'Estq. tabela', 'Observação', 'Embalagem', 'Qtde mín.', 'Comprador', 'UN', 'Preço', 'Estoque', 'Orç.', 'Cliente',
), 'as colunas da cotacao: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir($lista['linhas'][0]['chave'] === '400' && $lista['incluir']['permitido'] === false, 'a linha: ' . json_encode($lista['linhas'][0]));
$sql = $banco->ultima('LIMIT');
foreach (array('D009_C004_Id = 3', "(T004_Flag_Comprar = 'S' OR T004A_Flag_Solicitar_Prazo_Compras = 'S')", 'T219_Id IS NULL', 'T006_Id IS NULL', "T003_Flag_Status_Orcamento = 'P'", "D006_Flag_Estoque = 'D'", 'GROUP BY T004_Id') as $trecho) {
    exigir(str_contains($sql, $trecho), 'a cotacao (grid.php:1167-1175) sem ' . $trecho . ': ' . $sql);
}

// Compras Emergência: Cotar, Cotando e Comprar (srm001TabComprasEmergencia, srm001/tab.php:285-292).
$cotar = array(
    'Vendedor', 'Código', 'Sub-item', 'Descrição', 'Marca', 'Qtde ped.', 'Falta', 'Cotar', 'Embalagem', 'Qtde mín.', 'Estq. reserv.',
    'Estq. físico', 'Estq. líquido', 'Estq. loja', 'OC', 'Estq. fora', 'Estq. tabela', 'Observação', 'Comprador', 'UN', 'Preço',
    'Orç.', 'Ped.', 'Data', 'Cliente',
);
$banco = new BancoFalso();
[$status, $lista] = pedirJson('est', 'comprasemergencia', '', 'pagina=1', permissoes: array(95), banco: $banco, hardness: $compras);
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === $cotar, 'as colunas do Cotar: ' . $status . ' ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['abas'], 'rotulo', 'id') === array('' => 'Cotar', 'cotando' => 'Cotando', 'comprar' => 'Comprar'), 'as abas: ' . json_encode($lista['abas']));
$sql = $banco->ultima('LIMIT');
foreach (array('D009_C004_Id = 3', 'T005_Flag_Status NOT IN (4, 5, 8, 26, 13, 15, 6, 9, 20)', 'T219_Id IS NULL', 'T225_Id IS NULL', "T006_Flag_Nao_Comprar != 'S'", 'GROUP BY T006_Id', 'LEFT JOIN T219 ON T006_Id=T219_T006_Id') as $trecho) {
    exigir(str_contains($sql, $trecho), 'o Cotar (grid.php:1571-1588) sem ' . $trecho . ': ' . $sql);
}

$cotando = array_merge(array_slice($cotar, 0, 7), array('Qtde cot.', 'Fornecedor escolhido', 'Cot.'), array_slice($cotar, 8));
$banco = new BancoFalso();
[, $lista] = pedirJson('est', 'comprasemergencia', 'lista/cotando', 'pagina=1', permissoes: array(95), banco: $banco, hardness: $compras);
exigir(array_column($lista['colunas'], 'rotulo') === $cotando, 'as colunas do Cotando: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
foreach (array('T219_Id IS NOT NULL', 'IF(IFNULL(T005A_Flag_Tipo,1) = 1 , IFNULL(T006_T219_Id,0) <= 0 , IFNULL(T225_Id,0) <= 0)', 'LEFT JOIN T219 ON T006_Id=T219_T006_Id') as $trecho) {
    exigir(str_contains($sql, $trecho), 'o Cotando (grid.php:2433-2434) sem ' . $trecho . ': ' . $sql);
}

// O filtro Cotação do legado é uma expressão com vírgula (grid.php:2448).
$banco = new BancoFalso();
pedirJson('est', 'comprasemergencia', 'lista/cotando', 'pagina=1&' . rawurlencode('(ifnull(T219_T218_Id[[VIRGULA]]0))') . '=77', permissoes: array(95), banco: $banco, hardness: $compras);
exigir(str_contains($banco->ultima('LIMIT'), "(ifnull(T219_T218_Id,0)) LIKE '%77%'"), 'o filtro Cotacao: ' . $banco->ultima('LIMIT'));

$comprar = array_merge(array_slice($cotar, 0, 7), array('Qtde cot.', 'Comprar', 'Fornecedor escolhido', 'Cot.'), array_slice($cotar, 8));
$banco = new BancoFalso();
[, $lista] = pedirJson('est', 'comprasemergencia', 'lista/comprar', 'pagina=1', permissoes: array(95), banco: $banco, hardness: $compras);
exigir(array_column($lista['colunas'], 'rotulo') === $comprar, 'as colunas do Comprar: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
foreach (array('T219_Id IS NOT NULL', 'T225_Id IS NULL', 'IFNULL(T005A_Flag_Tipo,1) != 2', 'LEFT JOIN T219 ON T006_T219_Id=T219_Id') as $trecho) {
    exigir(str_contains($sql, $trecho), 'o Comprar (grid.php:2097-2104) sem ' . $trecho . ': ' . $sql);
}

// As abas na tela de compras de estoque, cada uma pela sua chave.
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1', permissoes: array(94, 95), banco: new BancoFalso(), hardness: $ambas);
exigir(array_column($lista['abas'], 'rota', 'rotulo') === array('Cotação Emergência' => '/fx/est/cotacaoemergencia/', 'Compras Emergência' => '/fx/est/comprasemergencia/'), 'as abas de emergencia: ' . json_encode($lista['abas']));
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1', permissoes: array(94, 95), banco: new BancoFalso(), hardness: $compras);
exigir(array_column($lista['abas'], 'rota', 'rotulo') === array('Compras Emergência' => '/fx/est/comprasemergencia/'), 'so a de compras: ' . json_encode($lista['abas']));
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1', permissoes: array(94), banco: new BancoFalso(), hardness: $ambas);
exigir(array_column($lista['abas'], 'rota', 'rotulo') === array(), 'sem a 95 nao ha emergencia: ' . json_encode($lista['abas']));

echo "ok\n";
