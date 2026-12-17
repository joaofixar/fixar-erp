<?php

// Ticket 01: Estoque (est003) sai do Hardness. A aba Produtos abre a ficha que o FX ERP já tem.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$com = array(110);
$banco = static fn (): BancoFalso => (new BancoFalso(array(array('achou' => '1'))))
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')));

[$status] = pedirJson('est', 'estoque', permissoes: array());
exigir($status === 403, 'sem a C029 110: ' . $status);

[$status, $lista, $b] = pedirJson('est', 'estoque', permissoes: $com, banco: $banco());
exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && $b->ultima('FROM D001') === '', 'produtos pedem filtro e nao consultam: ' . $status);
[$status, $lista, $b] = pedirJson('est', 'estoque', '', 'D001_Codigo_Produto=ABC', permissoes: $com, banco: $banco());
$sql = $b->ultima('FROM D001');
exigir($status === 200 && str_contains($sql, 'D009_C004_Id = 3') && str_contains($sql, 'ABC'), 'produtos da empresa, com o filtro: ' . $sql);
$rotulos = array_column($lista['abas'] ?? array(), 'rotulo');
foreach (array('Produtos', 'Locações', 'Outros Estoques', 'Balanço', 'Loja', 'Movimentação', 'Coletas', 'Participante') as $aba) {
    exigir(in_array($aba, $rotulos, true), 'aba ' . $aba . ': ' . json_encode($rotulos));
}
exigir(!in_array('D.E.', $rotulos, true) && !in_array('Montagens/Desmontagens', $rotulos, true), 'sem as C029 19 e 24 as abas somem: ' . json_encode($rotulos));
[, $comDe] = pedirJson('est', 'estoque', permissoes: array(110, 19), banco: $banco());
[, $comMontagem] = pedirJson('est', 'estoque', permissoes: array(110, 24), banco: $banco());
exigir(in_array('D.E.', array_column($comDe['abas'] ?? array(), 'rotulo'), true), 'a C029 19 mostra D.E.');
exigir(in_array('Montagens/Desmontagens', array_column($comMontagem['abas'] ?? array(), 'rotulo'), true), 'a C029 24 mostra montagens');

[, $abriu] = pedirJson('est', 'estoque', 'comando/produto', post: array('chaves' => array('42')), envio: true, permissoes: $com, banco: $banco());
exigir(($abriu['ok'] ?? false) === true && ($abriu['abrir']['rota'] ?? '') === '/fx/cad/produtos/' && ($abriu['abrir']['chave'] ?? '') === '42', 'abrir o produto cai na ficha: ' . json_encode($abriu));

[, $locacoes, $b] = pedirJson('est', 'estoque', 'lista/locacoes', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM D004'), 'D004_C004_Id = 3') && in_array('Local', array_column($locacoes['colunas'] ?? array(), 'rotulo'), true), 'locacoes da empresa: ' . $b->ultima('FROM D004'));

[$status] = pedirJson('est', 'defeitos', permissoes: array());
exigir($status === 403, 'outros estoques sem a C029 110: ' . $status);
[, $defeitos, $b] = pedirJson('est', 'defeitos', '', 'D001_Codigo_Produto=ABC', permissoes: $com, banco: $banco());
$sql = $b->ultima('FROM T206');
$rotulos = array_column($defeitos['colunas'] ?? array(), 'rotulo');
foreach (array('Data', 'Produto', 'Descrição', 'Marca', 'Quantidade', 'Pedidos', 'Saldo', 'Defeito', 'Tipo', 'Sigla', 'Solicitante') as $coluna) {
    exigir(in_array($coluna, $rotulos, true), 'coluna ' . $coluna . ': ' . json_encode($rotulos));
}
exigir(str_contains($sql, 'D009_C004_Id = 3') && $b->ultima('T006_Quantidade_Pedidos') !== '', 'defeitos da empresa, com os pedidos: ' . $sql);
$filtros = array_column($defeitos['filtros'] ?? array(), 'rotulo');
foreach (array('Cód. Produto', 'Descrição Produto', 'Data', 'Defeito') as $filtro) {
    exigir(in_array($filtro, $filtros, true), 'filtro ' . $filtro . ': ' . json_encode($filtros));
}

$incluir = (new BancoFalso())->quando('fx_estoque_produto_empresa', array(array('D009_Id' => '15')));
[, $gravou, $b] = pedirJson('est', 'defeitos', 'form', '', array(
    'T206_D009_Id' => '15', 'T206_Quantidade' => '2', 'T206_Descricao_Defeito' => 'Riscado', 'T206_Data' => '17/12/2026',
), true, $com, $incluir);
exigir(($gravou['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'INSERT INTO T206') && str_contains(implode("\n", $b->passos), "T206_C007_Id = '7'"), 'inclui e grava o usuario: ' . json_encode($b->passos));
[, $recusou] = pedirJson('est', 'defeitos', 'form', '', array(
    'T206_D009_Id' => '99', 'T206_Quantidade' => '2', 'T206_Descricao_Defeito' => 'Riscado',
), true, $com, new BancoFalso());
exigir(($recusou['ok'] ?? true) === false, 'produto de outra empresa nao entra: ' . json_encode($recusou));

[, $marcou, $b] = pedirJson('est', 'defeitos', 'celula', post: array('chave' => '4', 'campo' => 'T206_Flag_Marcado', 'valor' => 'S'), envio: true, permissoes: $com, banco: $banco());
exigir(($marcou['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T206_Flag_Marcado = 'S'"), 'marca a linha: ' . json_encode($marcou) . ' ' . json_encode($b->passos));

[, $apagou, $b] = pedirJson('est', 'defeitos', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: $com, banco: $banco());
exigir(($apagou['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'DELETE FROM T206'), 'exclui: ' . json_encode($b->passos));
[, $apagou] = pedirJson('est', 'defeitos', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso(array(array('T206_Id' => '4'))))->quando('fx_estoque_defeito', array()));
exigir(($apagou['ok'] ?? true) === false && $apagou['geral'] === 'Este registro não é desta tela.', 'defeito de outra empresa nao exclui: ' . json_encode($apagou));

$marcado = (new BancoFalso(array(array('achou' => '1')), '80'))->quando('fx_estoque_marcados', array(array(
    'T206_Id' => '4', 'T206_D009_Id' => '15', 'D001_Codigo_Produto' => 'ABC', 'D001_Descricao_Produto' => 'Parafuso',
    'D082_Marca' => 'X', 'saldo' => '2', 'D001_D037_Id' => '1',
)));
[, $pedido, $b] = pedirJson('est', 'defeitos', 'comando/gerar', post: array('cliente' => '16'), envio: true, permissoes: $com, banco: $marcado);
$passos = implode("\n", $b->passos);
exigir(($pedido['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T005') && str_contains($passos, 'T005_C004_Id') && str_contains($passos, "'16'") && str_contains($passos, 'INSERT INTO T006') && str_contains($passos, 'T006_T206_Id') && str_contains($passos, "T206_Flag_Finalizado = 'F'"), 'gera o pedido das linhas marcadas: ' . $passos);
[, $pedido] = pedirJson('est', 'defeitos', 'comando/gerar', post: array('cliente' => '16'), envio: true, permissoes: $com, banco: new BancoFalso());
exigir(($pedido['ok'] ?? true) === false, 'sem linha marcada nao gera: ' . json_encode($pedido));
[, $ver] = pedirJson('est', 'defeitos', 'comando/pedidos', post: array('chaves' => array('4')), envio: true, permissoes: $com, banco: $banco()->quando('fx_estoque_pedidos', array(array('T005_Id' => '80'))));
exigir(($ver['abrir']['rota'] ?? '') === '/fx/ven/pedidos/' && ($ver['abrir']['chave'] ?? '') === '80', 've o pedido da linha: ' . json_encode($ver));

[$status, $balanco, $b] = pedirJson('est', 'balanco', permissoes: $com, banco: $banco());
exigir($status === 200 && ($balanco['pedeFiltro'] ?? false) === true && $b->ultima('FROM D001') === '', 'balanco pede filtro');
[, $balanco, $b] = pedirJson('est', 'balanco', '', 'D001_Codigo_Produto=ABC', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM D001'), 'D009_C004_Id = 3'), 'balanco da empresa: ' . $b->ultima('FROM D001'));
$rotulos = array_column($balanco['colunas'] ?? array(), 'rotulo');
foreach (array('Código', 'Descrição', 'Un', 'Locação', 'Quantidade', 'Contado', 'Ult. Balanço', 'Estq.Loc', 'Estq.Fís', 'Estq.Líq', 'Estq.Fora', 'Qte.OC', 'Marca', 'Freq. Venda') as $coluna) {
    exigir(in_array($coluna, $rotulos, true), 'balanco ' . $coluna . ': ' . json_encode($rotulos));
}
[, $celula, $b] = pedirJson('est', 'balanco', 'celula', post: array('chave' => '8', 'campo' => 'T066_Quantidade_Balanco', 'valor' => '3,50'), envio: true, permissoes: $com, banco: $banco());
exigir(($celula['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'T066_Quantidade_Balanco') && str_contains(implode("\n", $b->passos), "T066_Id = '8'"), 'grava a quantidade contada: ' . json_encode($b->passos));
[, $celula, $b] = pedirJson('est', 'balanco', 'celula', post: array('chave' => '8', 'campo' => 'T066_Flag_Balanco', 'valor' => 'S'), envio: true, permissoes: $com, banco: $banco());
exigir(($celula['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'T066_Flag_Balanco'), 'grava a marca de contado: ' . json_encode($b->passos));
[, $celula, $b] = pedirJson('est', 'balanco', 'celula', post: array('chave' => '8', 'campo' => 'T066_Quantidade_Balanco', 'valor' => '1'), envio: true, permissoes: $com, banco: (new BancoFalso())->quando('fx_estoque_locacao', array()));
exigir(($celula['ok'] ?? true) === false && $b->passos === array(), 'locacao de outra empresa nao grava: ' . json_encode($celula));

[, $loja, $b] = pedirJson('est', 'loja', '', 'D001_Codigo_Produto=ABC', permissoes: $com, banco: $banco());
exigir(($loja['titulo'] ?? '') === 'Preços para Alterar' && str_contains($b->ultima('FROM D001'), 'D009_C004_Id = 3'), 'precos da loja: ' . $b->ultima('FROM D001'));
$abasLoja = array_column($loja['abas'] ?? array(), 'rotulo');
foreach (array('Preços para Alterar', 'Reabastecimento', 'Histórico', 'Itens') as $aba) {
    exigir(in_array($aba, $abasLoja, true), 'loja ' . $aba . ': ' . json_encode($abasLoja));
}
[, $repo, $b] = pedirJson('est', 'loja', 'lista/reabastecimento', permissoes: $com, banco: $banco());
exigir(($repo['pedeFiltro'] ?? false) === true && $b->ultima('FROM D009') === '', 'reabastecimento pede filtro');
[, , $b] = pedirJson('est', 'loja', 'lista/reabastecimento', 'D001_Codigo_Produto=ABC', permissoes: $com, banco: $banco());
$sql = $b->ultima('FROM D009');
exigir(str_contains($sql, "D004_Local = 'LOJA'") && str_contains($sql, 'D009_C004_Id = 3'), 'reabastecimento da loja e da empresa: ' . $sql);
[, , $b] = pedirJson('est', 'loja', 'lista/historico', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM T239'), 'D009_C004_Id = 3'), 'historico da empresa: ' . $b->ultima('FROM T239'));
[, $itens, $b] = pedirJson('est', 'loja', 'lista/itens', permissoes: $com, banco: $banco());
exigir(($itens['pedeFiltro'] ?? false) === true && $b->ultima('FROM T239') === '', 'itens do historico pedem filtro');

[, $mov, $b] = pedirJson('est', 'movimentacao', permissoes: $com, banco: $banco());
exigir(($mov['pedeFiltro'] ?? false) === true && $b->ultima('FROM D009') === '', 'movimentacao pede filtro');
$filtros = array_column($mov['filtros'] ?? array(), 'rotulo');
foreach (array('Data', 'Cód Produto', 'Descrição', 'Marca', 'Departamento', 'Setor') as $filtro) {
    exigir(in_array($filtro, $filtros, true), 'movimentacao ' . $filtro . ': ' . json_encode($filtros));
}
[, , $b] = pedirJson('est', 'movimentacao', '', 'D001_Codigo_Produto=ABC&T001_Data_Lancamento=01/12/2026', permissoes: $com, banco: $banco());
$sql = $b->ultima('FROM D009');
exigir(str_contains($sql, 'D009_C004_Id = 3') && str_contains($sql, 'ABC') && str_contains($sql, '2026-12-01'), 'filtra data, codigo e empresa: ' . $sql);

[, $coletar, $b] = pedirJson('est', 'coletas', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM T224'), "T224_Flag_Status = '5'") && str_contains($b->ultima('FROM T224'), 'T224_C004_Id = 3'), 'coletar: ' . $b->ultima('FROM T224'));
$rotulos = array_column($coletar['colunas'] ?? array(), 'rotulo');
foreach (array('OC', 'Cot', 'Emissão', 'Fornecedor', 'Contato', 'UF', 'Valor Total', 'Valor pendente', 'Itens', 'Comprador') as $coluna) {
    exigir(in_array($coluna, $rotulos, true), 'coleta ' . $coluna . ': ' . json_encode($rotulos));
}
[, , $b] = pedirJson('est', 'coletas', 'lista/emcoleta', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM T224'), "T224_Flag_Status = '6'"), 'em coleta: ' . $b->ultima('FROM T224'));
[, , $b] = pedirJson('est', 'coletas', 'lista/coletado', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM T224'), "T224_Data_Hora_Coleta != '0000-00-00 00:00:00'"), 'coletado: ' . $b->ultima('FROM T224'));
$semMotorista = $banco()->quando('fx_coleta', array(array('T224_Flag_Status' => '5', 'T224_D109_Id' => '0', 'T224_Flag_Transporte_Coleta' => '0')));
[, $avancou] = pedirJson('est', 'coletas', 'comando/avancar', post: array('chaves' => array('9')), envio: true, permissoes: $com, banco: $semMotorista);
exigir(($avancou['geral'] ?? '') === 'O motorista e o tipo de transporte devem ser informados para prosseguir.', 'sem motorista nao avanca: ' . json_encode($avancou));
$comMotorista = $banco()->quando('fx_coleta', array(array('T224_Flag_Status' => '6', 'T224_D109_Id' => '4', 'T224_Flag_Transporte_Coleta' => '1')));
[, $avancou, $b] = pedirJson('est', 'coletas', 'comando/avancar', post: array('chaves' => array('9'), 'aba' => 'emcoleta'), envio: true, permissoes: $com, banco: $comMotorista);
$passos = implode("\n", $b->passos);
exigir(($avancou['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '7'") && str_contains($passos, 'T224_Data_Hora_Coleta') && str_contains($passos, date('Y-m-d')), 'em coleta passa a coletado: ' . $passos);

[, $deTerceiros, $b] = pedirJson('est', 'terceiros', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM T001'), 'D009_C004_Id = 3') && str_contains($b->ultima('FROM T001'), 'D004_Indicador_Propriedade = 2'), 'estoque de terceiros: ' . $b->ultima('FROM T001'));
exigir(in_array('Estoque em Terceiros', array_column($deTerceiros['abas'] ?? array(), 'rotulo'), true), 'a aba em terceiros');
[, , $b] = pedirJson('est', 'terceiros', 'lista/em', permissoes: $com, banco: $banco());
exigir(str_contains($b->ultima('FROM T001'), 'D004_Indicador_Propriedade = 1'), 'estoque em terceiros: ' . $b->ultima('FROM T001'));

[$status] = pedirJson('est', 'divergenciasestoque', permissoes: $com);
exigir($status === 403, 'D.E. sem a C029 19: ' . $status);
[, , $b] = pedirJson('est', 'divergenciasestoque', permissoes: array(19), banco: $banco());
exigir(str_contains($b->ultima('FROM T029'), 'T029_C004_Id = 3'), 'divergencia da empresa: ' . $b->ultima('FROM T029'));

[$status] = pedirJson('est', 'montagens', permissoes: $com);
exigir($status === 403, 'montagens sem a C029 24: ' . $status);
[, , $b] = pedirJson('est', 'montagens', permissoes: array(24), banco: $banco());
exigir(str_contains($b->ultima('FROM T047'), 'T047_C004_Id = 3'), 'montagem da empresa: ' . $b->ultima('FROM T047'));

$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$menu = array();
foreach ($fonte as $entrada) {
    $menu[$entrada['grupo'] . '|' . $entrada['nome']] = $entrada;
}
$estoque = $menu['Estoque|Estoque'];
exigir(($estoque['tela'] ?? '') === 'est/estoque' && ($estoque['c029'] ?? null) === 110 && ($estoque['codigo'] ?? '') === 'EST' && ($estoque['cheia'] ?? false) === true && !isset($estoque['legado']), 'o menu abre a tela nova: ' . json_encode($estoque));
exigir(str_contains((string) ($menu['Estoque|P.C.P.']['legado'] ?? ''), 'est017'), 'o P.C.P. continua no Hardness');

echo "ok\n";
