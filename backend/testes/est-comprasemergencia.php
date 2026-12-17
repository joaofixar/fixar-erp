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

// Marcar, cotação manual e automática, transferência, loja e ordem de produção.
$orcamento = static fn (string $nome, array $post = array(), ?BancoFalso $b = null, array $permissoes = array(95)): array => pedirJson(
    'est', 'cotacaoemergencia', 'comando/' . $nome, post: $post, envio: true, permissoes: $permissoes, banco: $b ?? new BancoFalso(), hardness: $cotacao
);
$pedido = static fn (string $nome, array $post = array(), ?BancoFalso $b = null, array $permissoes = array(95)): array => pedirJson(
    'est', 'comprasemergencia', 'comando/' . $nome, post: $post, envio: true, permissoes: $permissoes, banco: $b ?? new BancoFalso(), hardness: $compras
);

[$status] = $orcamento('marcar', array('chaves' => array('400'), 'valor' => 'S'), null, array());
exigir($status === 403, 'marcar a emergencia sem a 95: ' . $status);
[, $marca, $b] = $orcamento('marcar', array('chaves' => array('400'), 'valor' => 'S'));
exigir(str_contains(implode("\n", $b->passos), "T004_Flag_Gerar_Cotacao = 'S'") && str_contains(implode("\n", $b->passos), 'T004_C007_Id_Comprador = 7') && str_contains(implode("\n", $b->passos), 'T004_Id IN (400)'), 'marca o orcamento (grid_func-ajax.php:514): ' . implode("\n", $b->passos));
[, $marca, $b] = $pedido('marcar', array('chaves' => array('60'), 'campo' => 'cotar', 'valor' => 'N'));
exigir(str_contains(implode("\n", $b->passos), "T006_Flag_Gerar_Cotacao = 'N'") && str_contains(implode("\n", $b->passos), 'T006_C007_Id_Comprador = 0'), 'desmarca o pedido: ' . implode("\n", $b->passos));
[, $marca, $b] = $pedido('marcar', array('chaves' => array('60'), 'campo' => 'producao', 'valor' => 'S'));
exigir(str_contains(implode("\n", $b->passos), "T006_Flag_Gerar_Producao = 'S'"), 'marca para produzir (est017/grid_func-ajax.php:72): ' . implode("\n", $b->passos));

[, $manual] = $orcamento('cotacaoManual');
exigir(($manual['geral'] ?? '') === 'Não foi selecionado nenhum item para cotar.', 'manual sem item: ' . json_encode($manual));
[, $manual] = $orcamento('cotacaoManual', array(), (new BancoFalso())->quando('fx_emerg_conta', array(array('total' => '2'))));
exigir(str_contains((string) ($manual['confirmar'] ?? ''), 'dos 2 itens selecionados'), 'a pergunta manual: ' . json_encode($manual));
[, $manual] = $orcamento('cotacaoManual', array('confirmado' => 'S', 'cotacao' => '80'), (new BancoFalso())->quando('fx_emerg_conta', array(array('total' => '1'))));
exigir(($manual['geral'] ?? '') === 'Não foi possível localizar a cotação informada, verifique o número da cotação!', 'cotacao inexistente: ' . json_encode($manual));
$itemOrcamento = array(array(
    'T004_Id' => '400', 'D001_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'quantidade' => '3',
    'D009_Id' => '70', 'T004_Valor_Preco_Sem_Desconto_Unitario' => '2.00', 'D009_C004_Id' => '3', 'D005_Id' => '9',
    'D037_Id' => '2', 'D049_Origem_Mercadoria' => '0', 'D083_Codigo_Produto_Fornecedor' => 'FOR-1',
));
[, $manual, $b] = $orcamento('cotacaoManual', array('confirmado' => 'S', 'cotacao' => '80'), (new BancoFalso())
    ->quando('fx_emerg_conta', array(array('total' => '1')))
    ->quando('fx_emerg_existe', array(array('T218_Id' => '80')))
    ->quando('fx_emerg_manual', $itemOrcamento));
$passos = implode("\n", $b->passos);
exigir(($manual['ok'] ?? false) === true && ($manual['chave'] ?? '') === '80' && str_contains($passos, 'INSERT INTO T219') && str_contains($passos, 'T219_T004_Id') && str_contains($passos, "'80'") && !str_contains($passos, 'INSERT INTO T218'), 'poe o item na cotacao existente: ' . $passos);

[, $auto] = $orcamento('cotacaoAutomatica');
exigir(($auto['geral'] ?? '') === 'Nenhum produto foi selecionado', 'automatica sem item: ' . json_encode($auto));
[, $auto] = $orcamento('cotacaoAutomatica', array(), (new BancoFalso())->quando('fx_emerg_grupo', array(array('D024_Id' => '0', 'total' => '1'))));
exigir(($auto['geral'] ?? '') === 'Existe um produto sem fornecedor.', 'automatica sem fornecedor: ' . json_encode($auto));
[, $auto] = $orcamento('cotacaoAutomatica', array(), (new BancoFalso())->quando('fx_emerg_grupo', array(array('D024_Id' => '40', 'D024_Nome_Empresa' => 'ACO', 'ids' => '400', 'total' => '1'))));
exigir(str_contains((string) ($auto['confirmar'] ?? ''), 'Será gerada uma cotação para o fornecedor:') && str_contains((string) $auto['confirmar'], 'ACO 1 produtos'), 'a pergunta automatica: ' . json_encode($auto));
[, $auto, $b] = $orcamento('cotacaoAutomatica', array('confirmado' => 'S'), (new BancoFalso())
    ->quando('fx_emerg_grupo', array(array('D024_Id' => '40', 'D024_Nome_Empresa' => 'ACO', 'ids' => '400', 'total' => '1')))
    ->quando('fx_emerg_numero', array(array('proximo' => '3')))
    ->quando('fx_emerg_linhas', $itemOrcamento));
$passos = implode("\n", $b->passos);
exigir(($auto['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T218') && str_contains($passos, "'3'") && str_contains($passos, 'INSERT INTO T218A') && str_contains($passos, 'T219_T004_Id') && str_contains($passos, 'COMMIT'), 'gera a cotacao automatica (EST015.php:8914): ' . $passos);

[, $eng] = $pedido('cotacaoManual', array(), (new BancoFalso())->quando('fx_ped_eng', array(array('sem' => '1'))));
exigir(($eng['geral'] ?? '') === 'Há um item produzido sem engenharia', 'sem engenharia: ' . json_encode($eng));

[, $ot] = $pedido('transferencia');
exigir(($ot['geral'] ?? '') === 'Não foi selecionado nenhum item.', 'transferencia sem item: ' . json_encode($ot));
[, $ot] = $pedido('transferencia', array(), (new BancoFalso())->quando('fx_ot_conta', array(array('total' => '2'))));
exigir(str_contains((string) ($ot['confirmar'] ?? ''), 'Ordem de Transferência para os 2 itens'), 'a pergunta da transferencia: ' . json_encode($ot));
$linhaOt = array(array('T006_Id' => '60', 'D049_Id' => '9', 'D009_Id' => '70', 'D001_Codigo_Produto' => 'P1', 'Falta' => '5'));
[, $ot] = $pedido('transferencia', array('confirmado' => 'S', 'empresa' => '2'), (new BancoFalso())
    ->quando('fx_ot_conta', array(array('total' => '1')))
    ->quando('fx_ot_linhas', $linhaOt)
    ->quando('fx_ot_estoque', array(array('D009_Quantidade_Estoque_Liquido' => '1'))));
exigir(str_contains((string) ($ot['geral'] ?? ''), 'não possui estoque suficiente') && str_contains((string) $ot['geral'], 'requerido: 5'), 'estoque da origem: ' . json_encode($ot));
[, $ot, $b] = $pedido('transferencia', array('confirmado' => 'S', 'empresa' => '2'), (new BancoFalso())
    ->quando('fx_ot_conta', array(array('total' => '1')))
    ->quando('fx_ot_linhas', $linhaOt)
    ->quando('fx_ot_estoque', array(array('D009_Quantidade_Estoque_Liquido' => '8')))
    ->quando('fx_ot_empresa', array(array('C004_D024_Id' => '15', 'D024_Flag_Revenda_Consumidor' => 'N')))
    ->quando('fx_ot_local', array(array('D009_Id' => '70', 'D001_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'D001_D037_Id' => '2'))));
$passos = implode("\n", $b->passos);
exigir(($ot['abrir']['rota'] ?? '') === '/fx/est/ordens/' && str_contains($passos, 'INSERT INTO T224') && str_contains($passos, "'2'") && str_contains($passos, 'INSERT INTO T225') && str_contains($passos, "T006_Flag_Gerar_Cotacao = 'N'"), 'gera a transferencia (EST016.php:5511): ' . $passos);

[, $loja] = $pedido('loja');
exigir(($loja['geral'] ?? '') === 'Nenhum produto foi selecionado', 'loja sem item: ' . json_encode($loja));
[, $loja] = $pedido('loja', array(), (new BancoFalso())->quando('fx_loja_linhas', array(array('T006_Id' => '60', 'T006_Codigo_Produto' => 'P1', 'T006_D009_Id' => '70', 'Falta' => '2', 'D009_Quantidade_Estoque_Loja' => '0'))));
exigir(str_contains((string) ($loja['geral'] ?? ''), 'Não há locação LOJA vinculada') && str_contains((string) $loja['geral'], 'Processo abortado.'), 'sem locacao loja: ' . json_encode($loja));
[, $loja, $b] = $pedido('loja', array(), (new BancoFalso())
    ->quando('fx_loja_linhas', array(array(
        'T006_Id' => '60', 'T006_D024_Id' => '8', 'T006_D009_Id' => '70', 'T006_T066_Id' => '4', 'T006_C004_Id' => '3',
        'T006_Codigo_Produto' => 'P1', 'Falta' => '2', 'D009_Quantidade_Estoque_Loja' => '9', 'T006_Valor_Preco_Unitario' => '3',
        'T006_Valor_Custo_Unitario' => '1', 'D004_Id_Destino' => '6',
    )))
    ->quando('fx_loja_local', array(array('T066_Id' => '5', 'D004_Id' => '7'))));
$passos = implode("\n", $b->passos);
exigir(($loja['geral'] ?? '') === 'Transferência realizada com sucesso.' && substr_count($passos, 'INSERT INTO T001') === 2 && str_contains($passos, "'S'") && str_contains($passos, "'E'") && substr_count($passos, 'INSERT INTO T186') === 2 && str_contains($passos, "T006_Flag_Gerar_Cotacao = 'N'"), 'transfere da loja (EST009.php:174): ' . $passos);

[, $op] = $pedido('ordemProducao');
exigir(($op['geral'] ?? '') === 'Nenhum produto foi selecionado, por favor verifique!', 'op sem item: ' . json_encode($op));
[, $op] = $pedido('ordemProducao', array(), (new BancoFalso())->quando('fx_op_linhas', array(array(
    'T006_Id' => '60', 'D009_Id' => '70', 'D001_Id' => '11', 'Saldo' => '4', 'T006_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'D037_Unidade' => 'UN',
))));
exigir(str_contains((string) ($op['confirmar'] ?? ''), 'P1 - PARAFUSO - 4 UN'), 'a pergunta da op: ' . json_encode($op));
[, $op, $b] = $pedido('ordemProducao', array('confirmado' => 'S'), (new BancoFalso())->quando('fx_op_linhas', array(array(
    'T006_Id' => '60', 'D009_Id' => '70', 'D001_Id' => '11', 'Saldo' => '4', 'T006_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'D037_Unidade' => 'UN',
))));
$passos = implode("\n", $b->passos);
exigir(($op['geral'] ?? '') === 'Ordem de produção gerada com sucesso' && str_contains($passos, 'INSERT INTO T255') && str_contains($passos, 'INSERT INTO T255A') && str_contains($passos, 'INSERT INTO T256') && str_contains($passos, 'INSERT INTO T256A') && str_contains($passos, 'INSERT INTO T261') && str_contains($passos, 'D074_D001_Id = 11'), 'gera a op (EST017.php:35): ' . $passos);

echo "ok\n";
