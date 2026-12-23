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
$producao = static fn (string $nome, array $post = array(), ?BancoFalso $b = null): array => pedirJson(
    'est', 'producaoemergencia', 'comando/' . $nome, post: $post, envio: true, permissoes: array(95), banco: $b ?? new BancoFalso(), hardness: array('C031' => array('desabilitarProducaoEmergencia' => 'N'))
);

[$status] = $orcamento('marcar', array('chaves' => array('400'), 'valor' => 'S'), null, array());
exigir($status === 403, 'marcar a emergencia sem a 95: ' . $status);
[, $marca, $b] = $orcamento('marcar', array('chaves' => array('400'), 'valor' => 'S'));
exigir(str_contains(implode("\n", $b->passos), "T004_Flag_Gerar_Cotacao = 'S'") && str_contains(implode("\n", $b->passos), 'T004_C007_Id_Comprador = 7') && str_contains(implode("\n", $b->passos), 'T004_Id IN (400)'), 'marca o orcamento (grid_func-ajax.php:514): ' . implode("\n", $b->passos));
[, $marca, $b] = $pedido('marcar', array('chaves' => array('60'), 'campo' => 'cotar', 'valor' => 'N'));
exigir(str_contains(implode("\n", $b->passos), "T006_Flag_Gerar_Cotacao = 'N'") && str_contains(implode("\n", $b->passos), 'T006_C007_Id_Comprador = 0'), 'desmarca o pedido: ' . implode("\n", $b->passos));
[, $marca, $b] = $producao('marcar', array('chaves' => array('60'), 'valor' => 'S'));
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

[, $eng] = $pedido('cotacaoManual', array(), (new BancoFalso())->quando('fx_emerg_conta', array(array('total' => '2', 'sem' => '1'))));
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
        'T006_Valor_Custo_Unitario' => '1', 'D004_Destino' => '6',
    )))
    ->quando('fx_loja_local', array(array('T066_Id' => '5', 'D004_Id' => '7'))));
$passos = implode("\n", $b->passos);
exigir(($loja['geral'] ?? '') === 'Transferência realizada com sucesso.' && substr_count($passos, 'INSERT INTO T001') === 2 && str_contains($passos, "'S'") && str_contains($passos, "'E'") && substr_count($passos, 'INSERT INTO T186') === 2 && str_contains($passos, "T006_Flag_Gerar_Cotacao = 'N'"), 'transfere da loja (EST009.php:174): ' . $passos);

[, $op] = $producao('ordemProducao');
exigir(($op['geral'] ?? '') === 'Nenhum produto foi selecionado, por favor verifique!', 'op sem item: ' . json_encode($op));
[, $op] = $producao('ordemProducao', array(), (new BancoFalso())->quando('fx_op_linhas', array(array(
    'T006_Id' => '60', 'D009_Id' => '70', 'D001_Id' => '11', 'Saldo' => '4', 'T006_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'D037_Unidade' => 'UN',
))));
exigir(str_contains((string) ($op['confirmar'] ?? ''), 'P1 - PARAFUSO - 4 UN'), 'a pergunta da op: ' . json_encode($op));
[, $op, $b] = $producao('ordemProducao', array('confirmado' => 'S'), (new BancoFalso())->quando('fx_op_linhas', array(array(
    'T006_Id' => '60', 'D009_Id' => '70', 'D001_Id' => '11', 'Saldo' => '4', 'T006_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'D037_Unidade' => 'UN',
))));
$passos = implode("\n", $b->passos);
exigir(($op['geral'] ?? '') === 'Ordem de produção gerada com sucesso' && str_contains($passos, 'INSERT INTO T255') && str_contains($passos, 'INSERT INTO T255A') && str_contains($passos, 'INSERT INTO T256') && str_contains($passos, 'INSERT INTO T256A') && str_contains($passos, 'INSERT INTO T261') && str_contains($passos, 'D074_D001_Id = 11'), 'gera a op (EST017.php:35): ' . $passos);

// As leituras partem da grade de cada aba, com o que a pessoa marcou (gInsertExtraWhere, est009/grid_func-ajax.php:425 e 576).
$orcamentoMarcado = array('LEFT JOIN D009 on D009_Id=T004_D009_Id', 'LEFT JOIN D001 on D001_Id=D049_D001_Id', 'D009_C004_Id = 3', 'T219_Id IS NULL', "T004_Flag_Gerar_Cotacao = 'S'", 'T004_C007_Id_Comprador = 7');
$pedidoMarcado = array('LEFT JOIN D009 on D009_Id=T006_D009_Id', 'LEFT JOIN D001 on D001_Id=D049_D001_Id', 'D009_C004_Id = 3', 'T219_Id IS NULL', "T006_Flag_Gerar_Cotacao = 'S'", 'T006_C007_Id_Comprador = 7');
$contem = static function (string $sql, array $trechos, string $caso): void {
    foreach ($trechos as $trecho) {
        exigir(str_contains($sql, $trecho), $caso . ' sem ' . $trecho . ': ' . $sql);
    }
};
$desfaz = static function (array $resposta, BancoFalso $b, string $caso): void {
    exigir(($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') !== '' && !in_array('COMMIT', $b->passos, true) && ($b->passos === array() || end($b->passos) === 'ROLLBACK'), $caso . ' recusa e desfaz: ' . json_encode($resposta) . ' ' . implode("\n", $b->passos));
};

$grupo = array(array('D024_Id' => '40', 'D024_Nome_Empresa' => 'ACO', 'ids' => '400,401', 'total' => '2'));
$prontoAuto = static fn (?string $falha = null, array|false $resposta = false): BancoFalso => ($falha === null ? new BancoFalso() : (new BancoFalso())->quando($falha, static fn (): array|false => $resposta))
    ->quando('fx_emerg_conta', array(array('total' => '2', 'sem' => '0')))
    ->quando('fx_emerg_grupo', $grupo)
    ->quando('fx_emerg_numero', array(array('proximo' => '3')))
    ->quando('fx_emerg_linhas', $itemOrcamento)
    ->quando('fx_ped_comp', array(array('D009_Id' => '71', 'D009_C004_Id' => '3', 'D001_Codigo_Produto' => 'C1', 'D074_Quantidade' => '2')));
[, , $b] = $orcamento('cotacaoAutomatica', array('confirmado' => 'S'), $prontoAuto());
$contem($b->ultima('fx_emerg_conta'), $orcamentoMarcado, 'a conta do orcamento');
$contem($b->ultima('fx_emerg_grupo'), array_merge($orcamentoMarcado, array('GROUP_CONCAT(DISTINCT T004_Id)', 'GROUP BY Fornecedor.D024_Id')), 'o grupo do orcamento');
$contem($b->ultima('fx_emerg_linhas'), array_merge($orcamentoMarcado, array('T004_Id IN (400, 401)', 'D083_D024_Id = 40', 'D009_Quantidade_Estoque_Liquido>0')), 'as linhas do orcamento');
[, , $b] = $pedido('cotacaoAutomatica', array('confirmado' => 'S'), $prontoAuto());
$contem($b->ultima('fx_emerg_conta'), array_merge($pedidoMarcado, array('D074_D001_Id = D001_Id')), 'a conta do pedido');
$contem($b->ultima('fx_emerg_grupo'), array_merge($pedidoMarcado, array('GROUP BY Fornecedor.D024_Id')), 'o grupo do pedido');
$contem($b->ultima('fx_emerg_linhas'), array_merge($pedidoMarcado, array('T006_Id IN (400, 401)', 'D083_D024_Id = 40')), 'as linhas do pedido');

// Um item com dois fornecedores (T241) entra nas duas cotacoes: as linhas sao lidas antes do primeiro INSERT.
$doisGrupos = array($grupo[0], array('D024_Id' => '41', 'D024_Nome_Empresa' => 'INOX', 'ids' => '400', 'total' => '1'));
$banco = new BancoFalso();
$banco->quando('fx_emerg_conta', array(array('total' => '2')))->quando('fx_emerg_grupo', $doisGrupos)->quando('fx_emerg_numero', array(array('proximo' => '3')))
    ->quando('fx_emerg_linhas', static fn (): array => str_contains(implode("\n", $banco->passos), 'INSERT INTO T219') ? array() : $itemOrcamento);
[, $auto, $banco] = $orcamento('cotacaoAutomatica', array('confirmado' => 'S'), $banco);
exigir(($auto['ok'] ?? false) === true && substr_count(implode("\n", $banco->passos), 'INSERT INTO T219') === 2, 'as duas cotacoes levam o item: ' . json_encode($auto));

// O contato da ultima cotacao, se ativo; senao, o primeiro ativo do fornecedor (EST015.php:8892-8903).
[, , $b] = $orcamento('cotacaoAutomatica', array('confirmado' => 'S'), $prontoAuto()->quando('fx_emerg_ativo', array(array('D013_Id' => '19')))->quando('fx_emerg_d013', array(array('T218_D013_Id' => '15', 'D013_Flag_Ativo' => 'N'))));
exigir(str_contains(implode("\n", $b->passos), "'19'") && !str_contains(implode("\n", $b->passos), "'15'"), 'o contato inativo da lugar ao ativo: ' . implode("\n", $b->passos));
[, , $b] = $orcamento('cotacaoAutomatica', array('confirmado' => 'S'), $prontoAuto()->quando('fx_emerg_d013', array(array('T218_D013_Id' => '15', 'D013_Flag_Ativo' => 'S'))));
exigir(str_contains(implode("\n", $b->passos), "'15'"), 'o contato ativo fica: ' . implode("\n", $b->passos));

foreach (array('fx_emerg_conta', 'fx_emerg_grupo', 'fx_emerg_numero', 'fx_emerg_d013', 'fx_emerg_linhas') as $falha) {
    [, $auto, $b] = $orcamento('cotacaoAutomatica', array('confirmado' => 'S'), $prontoAuto($falha));
    $desfaz($auto, $b, 'automatica com ' . $falha . ' falhando');
}
[, $auto, $b] = $orcamento('cotacaoAutomatica', array('confirmado' => 'S'), $prontoAuto('fx_emerg_linhas', array()));
$desfaz($auto, $b, 'automatica sem linhas');

$produzido = array(array('T006_Id' => '60', 'D001_Id' => '11', 'D049_Flag_Tipo' => 'PD', 'Qtde_Comprar' => '3', 'D001_Codigo_Produto' => 'PA'));
[, $auto, $b] = $pedido('cotacaoAutomatica', array('confirmado' => 'S'), $prontoAuto('fx_emerg_linhas', $produzido));
$contem($b->ultima('fx_ped_comp'), array('LEFT JOIN D001 ON D001_Id = D074_D001_Id_Composicao', 'LEFT JOIN D009 ON D009_D049_Id = D049_Id', 'LEFT JOIN D083', 'D083_D024_Id = 40', 'D074_D001_Id = 11', 'D009_C004_Id = 3'), 'os componentes (EST015.php:9226)');
exigir(($auto['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "'C1'") && str_contains(implode("\n", $b->passos), "'6'"), 'cota o componente na quantidade dele: ' . implode("\n", $b->passos));
foreach (array(false, array()) as $resposta) {
    [, $auto, $b] = $pedido('cotacaoAutomatica', array('confirmado' => 'S'), (new BancoFalso())->quando('fx_ped_comp', static fn (): array|false => $resposta)
        ->quando('fx_emerg_conta', array(array('total' => '1')))->quando('fx_emerg_grupo', $grupo)->quando('fx_emerg_numero', array(array('proximo' => '3')))->quando('fx_emerg_linhas', $produzido));
    $desfaz($auto, $b, 'produzido sem componente lido');
}

$prontoManual = static fn (?string $falha = null): BancoFalso => ($falha === null ? new BancoFalso() : (new BancoFalso())->quando($falha, static fn (): false => false))
    ->quando('fx_emerg_conta', array(array('total' => '1')))
    ->quando('fx_emerg_existe', array(array('T218_Id' => '80', 'T218_D024_Id' => '44')))
    ->quando('fx_emerg_manual', $itemOrcamento);
[, , $b] = $pedido('cotacaoManual', array('confirmado' => 'S', 'cotacao' => '80'), $prontoManual());
$contem($b->ultima('fx_emerg_manual'), array_merge($pedidoMarcado, array('D083_D024_Id = 44')), 'a manual do pedido, com o codigo do fornecedor da cotacao');
foreach (array('fx_emerg_conta', 'fx_emerg_existe', 'fx_emerg_manual') as $falha) {
    [, $manual, $b] = $orcamento('cotacaoManual', array('confirmado' => 'S', 'cotacao' => '80'), $prontoManual($falha));
    $desfaz($manual, $b, 'manual com ' . $falha . ' falhando');
}

$prontoOt = static fn (?string $falha = null, array|false $resposta = false): BancoFalso => ($falha === null ? new BancoFalso() : (new BancoFalso())->quando($falha, static fn (): array|false => $resposta))
    ->quando('fx_ot_conta', array(array('total' => '1')))
    ->quando('fx_ot_linhas', $linhaOt)
    ->quando('fx_ot_estoque', array(array('D009_Quantidade_Estoque_Liquido' => '8')))
    ->quando('fx_ot_empresa', array(array('C004_D024_Id' => '15')))
    ->quando('fx_ot_local', array(array('D009_Id' => '70', 'D001_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'D001_D037_Id' => '2', 'D009_Origem_Mercadoria' => '', 'D049_Origem_Mercadoria' => '5')));
[, , $b] = $pedido('transferencia', array('confirmado' => 'S', 'empresa' => '2'), $prontoOt());
$contem($b->ultima('fx_ot_conta'), $pedidoMarcado, 'a conta da transferencia');
$contem($b->ultima('fx_ot_linhas'), array_merge($pedidoMarcado, array('T006_Quantidade_OC')), 'as linhas da transferencia');
$contem($b->ultima('fx_ot_empresa'), array("C004_Flag_Ativo = 'S'", 'C004_Id <> 3'), 'a origem (est016/form.php:4889)');
$passos = implode("\n", $b->passos);
// O pedido aponta para o item da OC (EST016.php:5740); a T225 nao guarda o pedido.
$contem($passos, array('UPDATE T006 SET T006_T225_Id = 1', 'T225_Flag_Origem_Produto', "'5'", "D009_Flag_Cotar = 'N'"), 'a transferencia gravada');
exigir(!str_contains($passos, 'T225_T006_Id'), 'a T225_T006_Id nao existe: ' . $passos);
foreach (array('fx_ot_conta', 'fx_ot_linhas', 'fx_ot_estoque', 'fx_ot_empresa', 'fx_ot_local') as $falha) {
    foreach (array(false, array()) as $resposta) {
        [, $ot, $b] = $pedido('transferencia', array('confirmado' => 'S', 'empresa' => '2'), $prontoOt($falha, $resposta));
        $desfaz($ot, $b, 'transferencia com ' . $falha . ' ruim');
    }
}

$prontoLoja = static fn (?string $falha = null, array|false $resposta = false): BancoFalso => ($falha === null ? new BancoFalso() : (new BancoFalso())->quando($falha, static fn (): array|false => $resposta))
    ->quando('fx_loja_linhas', array(array('T006_Id' => '60', 'T006_D009_Id' => '70', 'T006_T066_Id' => '4', 'T006_C004_Id' => '3', 'T006_Codigo_Produto' => 'P1', 'Falta' => '2', 'D009_Quantidade_Estoque_Loja' => '9', 'D004_Destino' => '6')))
    ->quando('fx_loja_local', array(array('T066_Id' => '5', 'D004_Id' => '7')));
[, , $b] = $pedido('loja', array(), $prontoLoja());
$contem($b->ultima('fx_loja_linhas'), array('LEFT JOIN D009 on D009_Id=T006_D009_Id', 'D009_C004_Id = 3', "T006_Flag_Gerar_Cotacao = 'S'", 'SELECT T066_D004_Id FROM T066 WHERE T066_Id = T006_T066_Id'), 'as linhas da loja (EST009.php:68)');
exigir(str_contains(implode("\n", $b->passos), "'6'"), 'a entrada vai para a locacao do pedido: ' . implode("\n", $b->passos));
foreach (array('fx_loja_linhas', 'fx_loja_local') as $falha) {
    [, $loja, $b] = $pedido('loja', array(), $prontoLoja($falha));
    $desfaz($loja, $b, 'loja com ' . $falha . ' falhando');
    exigir(!str_contains((string) $loja['geral'], 'Não há locação LOJA'), 'a falha nao vira falta de locacao: ' . json_encode($loja));
}

$linhaOp = array(array('T006_Id' => '60', 'D009_Id' => '70', 'D001_Id' => '11', 'Saldo' => '4', 'T006_Codigo_Produto' => 'P1'));
$prontoOp = static fn (?string $falha = null): BancoFalso => ($falha === null ? new BancoFalso() : (new BancoFalso())->quando($falha, static fn (): false => false))->quando('fx_op_linhas', $linhaOp);
[, , $b] = $producao('ordemProducao', array('confirmado' => 'S'), $prontoOp());
$contem($b->ultima('fx_op_linhas'), array('LEFT JOIN D009 on D009_Id=T006_D009_Id', 'LEFT JOIN D037 on D037_Id=T006_D037_Id', 'D009_C004_Id = 3', "D049_Flag_Tipo IN ('PD', 'IN')", 'T006_Quantidade_OP', "T006_Flag_Gerar_Producao = 'S'", 'T006_C007_Id_Comprador = 7', 'GROUP BY T006_Id'), 'as linhas da op (est017/grid.php:214-236)');
foreach (array('fx_op_linhas', 'fx_op_ja') as $falha) {
    [, $op, $b] = $producao('ordemProducao', array('confirmado' => 'S'), $prontoOp($falha));
    $desfaz($op, $b, 'op com ' . $falha . ' falhando');
}

// A aba Comprar gera a OC (est009/grid.php:2169 e grid_func-ajax.php:876-1043) ou põe os itens numa que já existe (1212).
$compraC031 = static fn (array $mais): array => array('C031' => $compras['C031'] + $mais);
$oc = static fn (array $post, BancoFalso $b, array $mais = array(), array $permissoes = array(95)): array => pedirJson(
    'est', 'comprasemergencia', 'comando/ordemCompra', post: $post + array('aba' => 'comprar'), envio: true, permissoes: $permissoes, banco: $b, hardness: $compraC031($mais)
);
[, $lista] = pedirJson('est', 'comprasemergencia', 'lista/comprar', 'pagina=1', permissoes: array(95), banco: new BancoFalso(), hardness: $compras);
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array('ordemCompra'), 'o comando da aba Comprar: ' . json_encode($lista['comandos'] ?? null));
[$status] = $oc(array(), new BancoFalso(), array(), array());
exigir($status === 403, 'gerar oc sem a 95: ' . $status);

$linhaOc = static fn (array $sobre = array()): array => $sobre + array(
    'T006_Id' => '60', 'T219_Id' => '900', 'T218_Id' => '700', 'D024_Id' => '40', 'D024_Nome_Empresa' => 'ACO',
    'T219_Quantidade' => '10', 'Falta' => '4', 'T006_T005_Id' => '55', 'T006_Codigo_Produto' => 'P1', 'T006_Descricao_Produto' => 'PARAFUSO',
);
$itemOc = static fn (array $sobre = array()): array => $sobre + array(
    'T219_Id' => '901', 'T219_Codigo_Produto' => 'P2', 'T219_D006_Id' => '1', 'T219_D005_Id' => '1', 'T219_Flag_Origem_Produto' => '0',
    'D001_Flag_Pre_Cadastro' => 'N', 'T219_T004_Id' => '0', 'T219_T006_Id' => '61', 'T006_T219_Id' => '901', 'T219_T218_Id' => '701',
);
$prontoOc = static fn (array $linhas, ?string $falha = null, array|false $resposta = false): BancoFalso => ($falha === null ? new BancoFalso() : (new BancoFalso())->quando($falha, static fn (): array|false => $resposta))
    ->quando('fx_oc_itens', $linhas)
    ->quando('fx_verificar_oc', array(array('itens' => '1', 'ordens' => '1', 'compradores' => 'Ana')))
    ->quando('fx_oc_incluir', array($itemOc()))
    ->quando('fx_oc_existente', array(array('T224_Flag_Status' => '0', 'T224_D024_Id' => '40')))
    ->quando('fx_oc_novos', array(array('T225_Id' => '31')));

[, $resposta] = $oc(array(), new BancoFalso());
exigir(($resposta['geral'] ?? '') === 'Nenhum produto foi selecionado', 'oc sem marcado: ' . json_encode($resposta));
[, $resposta, $b] = $oc(array(), $prontoOc(array($linhaOc(), $linhaOc(array('T006_Id' => '61', 'T219_Id' => '901', 'T218_Id' => '701')))));
exigir(str_contains((string) ($resposta['confirmar'] ?? ''), 'Será gerada uma ordem de compra para o fornecedor: ACO 2 produto(s)') && !str_contains((string) $resposta['confirmar'], 'MAIOR'), 'uma pergunta por fornecedor, sem aviso com a chave desligada: ' . json_encode($resposta));
$contem($b->ultima('fx_oc_itens'), array('D009_C004_Id = 3', 'T006_T219_Id > 0', "T219_Flag_Comprar = 'S'", 'T225_Id IS NULL', 'LEFT JOIN T219 ON T006_T219_Id=T219_Id'), 'os itens da aba Comprar');
[, $resposta] = $oc(array(), $prontoOc(array($linhaOc(array('D024_Id' => '0')))));
exigir(($resposta['geral'] ?? '') === 'Existe um produto sem fornecedor.', 'oc sem fornecedor: ' . json_encode($resposta));

// O aviso de quantidade (grid_func-ajax.php:937-990) sai na pergunta, na ordem do pedido.
$acima = array($linhaOc(), $linhaOc(array('T006_Id' => '61', 'T006_T005_Id' => '54', 'T219_Quantidade' => '4')), $linhaOc(array('T006_Id' => '62', 'T006_T005_Id' => '50', 'T219_Quantidade' => '1200.5')));
[, $resposta] = $oc(array(), $prontoOc($acima), array('avisarQtaCompradaMaiorNecessario' => 'S'));
$texto = (string) ($resposta['confirmar'] ?? '');
exigir(str_contains($texto, 'Atenção, os itens abaixo estão com a quantidade na cotação MAIOR que a quantidade necessária para o pedido:') && str_contains($texto, 'Pedido: 55 | Código P1 - PARAFUSO')
    && str_contains($texto, 'Falta pedido : 4,00 / Quantidade cotação : 1.200,50') && !str_contains($texto, 'Pedido: 54') && strpos($texto, 'Pedido: 50') < strpos($texto, 'Pedido: 55'), 'o aviso de quantidade: ' . $texto);

// Duas cotações do mesmo fornecedor, uma OC só, tudo numa transação (grid_func-ajax.php:1020-1033).
$duas = array($linhaOc(), $linhaOc(array('T006_Id' => '61', 'T219_Id' => '901', 'T218_Id' => '701')));
[, $resposta, $b] = $oc(array('confirmado' => 'S'), $prontoOc($duas));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && ($resposta['abrir']['rota'] ?? '') === '/fx/est/ordens/' && substr_count($passos, 'INSERT INTO T224 ') === 1 && substr_count($passos, 'COMMIT') === 1 && end($b->passos) === 'COMMIT', 'uma OC por fornecedor: ' . json_encode($resposta) . ' ' . $passos);
$contem($passos, array('T219_T218_Id IN (701)', "T218_Flag_Perdido = 'F' WHERE T218_Id IN (701)", 'T220_T218_Id IN (701)', 'T223_T218_Id IN (701)', 'T222_T218_Id IN (701)', "CALL T225_Gravar_Totalizacao('31')"), 'a segunda cotacao entra na OC (EST015.php:1477-1490)');
// Dois fornecedores: duas OCs com o mesmo grupo.
$doisFornecedores = array($linhaOc(), $linhaOc(array('T006_Id' => '61', 'T219_Id' => '901', 'T218_Id' => '701', 'D024_Id' => '41', 'D024_Nome_Empresa' => 'INOX')));
[, $resposta, $b] = $oc(array('confirmado' => 'S'), $prontoOc($doisFornecedores));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && substr_count($passos, 'INSERT INTO T224 ') === 2 && substr_count($passos, 'COMMIT') === 1 && str_contains($passos, 'SET nova.T224_Grupo = primeira.T224_Grupo') && str_contains((string) ($resposta['geral'] ?? ''), 'Ordens de compra geradas com sucesso'), 'uma OC por fornecedor, um grupo: ' . json_encode($resposta) . ' ' . $passos);

// Nada fica pela metade: a falha na segunda desfaz a primeira.
foreach (array(array('fx_oc_itens', false), array('fx_oc_incluir', false), array('fx_oc_incluir', array()), array('fx_oc_novos', false),
    array('fx_oc_incluir', array($itemOc(array('T219_D006_Id' => '0')))), array('fx_oc_incluir', array($itemOc(array('T219_T004_Id' => '5', 'T219_T006_Id' => '0'))))) as [$falha, $ruim]) {
    [, $resposta, $b] = $oc(array('confirmado' => 'S'), $prontoOc($duas, $falha, $ruim));
    $desfaz($resposta, $b, 'oc com ' . $falha . ' ' . json_encode($ruim));
}
$b = $prontoOc($duas);
$b->recusar[] = 'T222_T218_Id IN (701)';
[, $resposta, $b] = $oc(array('confirmado' => 'S'), $b);
$desfaz($resposta, $b, 'oc com gravacao recusada');
[, $resposta, $b] = $oc(array('confirmado' => 'S'), $prontoOc($duas, 'fx_oc_incluir', array($itemOc(array('D001_Flag_Pre_Cadastro' => 'S')))), array('permiteOrdemCompraProdutoPreCadastro' => 'N'));
exigir(($resposta['geral'] ?? '') === 'Não é possível gerar OC para itens em pré-cadastro' && end($b->passos) === 'ROLLBACK', 'pre-cadastro: ' . json_encode($resposta));

// Numa OC que já existe (EST015.php:9686).
[, $resposta] = $oc(array('ordem' => '88'), $prontoOc($duas));
exigir(str_contains((string) ($resposta['confirmar'] ?? ''), 'na ordem de compra 88'), 'a pergunta de adicionar: ' . json_encode($resposta));
[, $resposta, $b] = $oc(array('ordem' => '88', 'confirmado' => 'S'), $prontoOc($duas));
$passos = implode("\n", $b->passos);
exigir(($resposta['geral'] ?? '') === 'Produto(s) incluido(s) com sucesso' && ($resposta['abrir']['chave'] ?? '') === '88' && !str_contains($passos, 'INSERT INTO T224 ') && end($b->passos) === 'COMMIT', 'adiciona na OC: ' . json_encode($resposta) . ' ' . $passos);
$contem($b->ultima('fx_oc_incluir'), array('T219_Id IN (900, 901)', 'ja.T225_T219_Id = T219_Id'), 'os itens marcados');
$contem($passos, array('INSERT INTO T225', "T219_Flag_Comprar = 'N'", "CALL T224_Gravar_Totalizacao_3('88')"), 'os itens na OC existente');
exigir(str_contains($b->ultima('fx_oc_existente'), "T224_C004_Id = '3'"), 'a OC e desta empresa: ' . $b->ultima('fx_oc_existente'));
foreach (array(
    array($duas, array(array('T224_Flag_Status' => '4', 'T224_D024_Id' => '40')), 'A ordem de compra informada deve estar pendente para adicionar novos produtos'),
    array($duas, array(array('T224_Flag_Status' => '0', 'T224_D024_Id' => '41')), 'O fornecedor da ordem de compra informada é diferente do fornecedor dos produtos cotados'),
    array($duas, array(), 'A ordem de compra informada não foi encontrada'),
    array($doisFornecedores, array(), 'Foram selecionados produtos de fornecedores diferentes'),
) as [$linhas, $existente, $mensagem]) {
    [, $resposta, $b] = $oc(array('ordem' => '88', 'confirmado' => 'S'), $prontoOc($linhas, 'fx_oc_existente', $existente));
    exigir(($resposta['geral'] ?? '') === $mensagem && !in_array('COMMIT', $b->passos, true), $mensagem . ': ' . json_encode($resposta));
}
[, $resposta] = $oc(array('ordem' => '88x', 'confirmado' => 'S'), $prontoOc($duas));
exigir(($resposta['geral'] ?? '') === 'A ordem de compra informada não foi encontrada', 'numero invalido: ' . json_encode($resposta));
foreach (array('fx_oc_existente', 'fx_oc_incluir', 'fx_oc_novos') as $falha) {
    [, $resposta, $b] = $oc(array('ordem' => '88', 'confirmado' => 'S'), $prontoOc($duas, $falha));
    $desfaz($resposta, $b, 'adicionar com ' . $falha . ' falhando');
}

// Montagens, Serviços e Produção (srm001/tab.php:139-147): o que falta e não se compra.
$faltas = array(
    'montagensemergencia' => array('desabilitarMontagemEmergencia', 'Montagens Emergência', array("D049_Flag_Tipo = 'MT'", 'T006_Quantidade_OC+IFNULL((SELECT SUM(T048_Quantidade)', 'T047_C004_Id = D009_C004_Id'),
        array('Vendedor', 'Código', 'Sub-item', 'Descrição', 'Marca', 'Qtde', 'Falta', 'Cotar', 'Embalagem', 'Qtde mín.', 'Estq. reserv.', 'Estq. físico', 'Estq. líquido', 'Estq. loja', 'OC', 'Aguard. mont.', 'Estq. fora', 'Observação', 'Comprador', 'UN', 'Preço', 'Orç.', 'Ped.', 'Data', 'Cliente')),
    'servicosemergencia' => array('desabilitarServicoEmergencia', 'Serviços Emergência', array("D049_Flag_Tipo = 'MD'", '+T006_Quantidade_OC) < T006_Quantidade', 'D042_D049_Id = D009_D049_Id'),
        array('Vendedor', 'Código', 'Sub-item', 'Descrição', 'Marca', 'Qtde', 'Falta', 'Embalagem', 'Qtde mín.', 'Estq. reserv.', 'Estq. físico', 'Estq. líquido', 'Estq. loja', 'OC', 'Estq. fora', 'Observação', 'Produto base', 'Comprador', 'UN', 'Preço', 'Orç.', 'Ped.', 'Data', 'Cliente')),
    'producaoemergencia' => array('desabilitarProducaoEmergencia', 'Produção Emergência', array("D049_Flag_Tipo IN ('PD', 'IN')", '+T006_Quantidade_OP) < T006_Quantidade'), null),
);
$todas = array('C031' => $ambas['C031']);
foreach ($faltas as $tela => [$chave, $rotulo, $trechos, $colunas]) {
    $ligada = array('C031' => array($chave => 'N'));
    $todas['C031'][$chave] = 'N';
    [$status] = pedirJson('est', $tela, '', 'pagina=1', permissoes: array(94), banco: new BancoFalso(), hardness: $ligada);
    exigir($status === 403, $tela . ' sem a 95: ' . $status);
    [$status] = pedirJson('est', $tela, '', 'pagina=1', permissoes: array(95), banco: new BancoFalso(), hardness: array('C031' => array($chave => 'S')));
    exigir($status === 404, $tela . ' desligada: ' . $status);
    $b = (new BancoFalso())->quando('COUNT(', array(array('total' => '1')))->quando('FROM T006', array(array('T006_Id' => '60', 'T006_Codigo_Produto' => 'P1')));
    [$status, $lista] = pedirJson('est', $tela, '', 'pagina=1&D001_Codigo_Produto=P1', permissoes: array(95), banco: $b, hardness: $ligada);
    exigir($status === 200 && $lista['incluir']['permitido'] === false, $tela . ' so leitura: ' . $status);
    exigir($colunas === null || array_column($lista['colunas'], 'rotulo') === $colunas, 'as colunas de ' . $tela . ': ' . json_encode(array_column($lista['colunas'], 'rotulo'), JSON_UNESCAPED_UNICODE));
    $contem($b->ultima('LIMIT'), array_merge($trechos, array('D009_C004_Id = 3', 'T005_Flag_Status = 14', '= T005_C004_Id', "D001_Codigo_Produto LIKE '%P1%'", 'GROUP BY T006_Id')), $tela);
}
$rotas = array('Cotação Emergência' => '/fx/est/cotacaoemergencia/', 'Compras Emergência' => '/fx/est/comprasemergencia/', 'Montagens Emergência' => '/fx/est/montagensemergencia/',
    'Serviços Emergência' => '/fx/est/servicosemergencia/', 'Produção Emergência' => '/fx/est/producaoemergencia/');
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1', permissoes: array(94, 95), banco: new BancoFalso(), hardness: $todas);
exigir(array_filter(array_column($lista['abas'], 'rota', 'rotulo')) === $rotas, 'as cinco abas de emergencia: ' . json_encode($lista['abas']));
[, $lista] = pedirJson('est', 'emergencia', '', 'pagina=1', permissoes: array(95), banco: new BancoFalso(), hardness: $todas);
exigir(array_filter(array_column($lista['abas'], 'rota', 'rotulo')) === array_slice($rotas, 1), 'as abas de quem so tem a 95: ' . json_encode($lista['abas']));
// Produzir e a ordem de produção são da aba Produção (est017/grid.php:295), não da Cotar.
[$status] = $pedido('ordemProducao');
exigir($status === 404, 'a aba Cotar nao gera op: ' . $status);

echo "ok\n";
