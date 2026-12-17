<?php

// Ordens de compra (est/ordens), só leitura: a lista do est016grid01 e a aba Produtos do
// est016GridProdutosPedido (src/hardness3/prog/est/est016/grid.php), e o histórico da T228 por
// consulta (est016GridHistorico). Entra na faixa do S.R.M. (Ordem Compra, C029 171, srm001/tab.php:48-50);
// na visão do fornecedor, as listas filhas seguem o srm001GridOrdensCompraFornecedor e o
// srm001GridProdutosOrdensComprasFornecedor.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('est', 'ordens', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 171 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T224', array(array('T224_Id' => '900', 'T224_Data_Emissao' => '2026-11-03', 'T224_Valor_Total' => '1234.5', 'Estoque' => 'MP,PE')));
[$status, $lista] = pedirJson('est', 'ordens', '', 'pagina=1', permissoes: array(171), banco: $banco);
exigir($status === 200, 'com a 171 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array(
    'OC', 'Cot', 'Emissão', 'Cód.', 'Razão social', 'Contato', 'UF', 'CFOP', 'Produtos', 'IPI', 'ICMS', 'ST', 'Valor total',
    'Valor pend.', 'Prazo', 'Status', 'Data status', 'Mail', 'NF', 'Comprador', 'Estoque', 'Analista', 'Data análise', 'Transportadora',
), 'as colunas do est016grid01, sem as de acao: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$linha = $lista['linhas'][0];
exigir($linha['chave'] === '900' && $linha['celulas'][2] === '03/11/2026' && $linha['celulas'][12] === '1.234,50' && $linha['celulas'][20] === 'MP,PE', 'a linha vem pronta: ' . json_encode($linha));
exigir($lista['incluir']['permitido'] === true, 'a OC se inclui pelo framework (ticket 22)');
exigir(array_column($lista['abas'] ?? array(), 'rotulo', 'id') === array('' => 'Ordens', 'produtos' => 'Produtos', 'divergencias' => 'Divergências', 'defeitos' => 'Defeitos'), 'as abas: ' . json_encode($lista['abas'] ?? null));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T224_C004_Id = 3') && str_contains($sql, '(T224_T224_Id_Agrupado <= 0 OR T224_T224_Id_Agrupado IS NULL)') && str_contains($sql, 'GROUP BY T224_Id'), 'da empresa, sem as agrupadas (grid.php:111-112): ' . $sql);
exigir(str_contains($sql, 'SELECT T228_Data FROM T228 WHERE T228_T224_Id = T224_Id ORDER BY T228_Id DESC LIMIT 1'), 'a data do ultimo status (srm001/grid.php:343): ' . $sql);
// ADR 0049: toda coluna de valor soma (produtos, impostos, total e pendente).
exigir(str_contains($banco->ultima('fx_totais'), 'T224_Valor_Total AS') && str_contains($banco->ultima('fx_totais'), 'T224_Valor_Pendente AS'), 'o rodape soma valor total e pendente: ' . $banco->ultima('fx_totais'));

$banco = (new BancoFalso())->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
pedirJson('est', 'ordens', '', 'pagina=1', permissoes: array(171), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'comprador.C007_Id = 7'), 'o vendedor ve as dele (grid.php:113): ' . $banco->ultima('LIMIT'));
$banco = new BancoFalso();
[$status, $lista] = pedirJson('est', 'ordens', '', 'pagina=1', permissoes: array(171), banco: $banco, hardness: array('C031' => array('obrigatorioFiltroTelaTransicao' => 'S')));
exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && $banco->ultima('FROM T224') === '', 'com a C031 obrigatorioFiltroTelaTransicao S nao le sem filtro (grid.php:23)');

// Produtos: filtro obrigatório; as colunas de custo e imposto só com a alçada 4 (colunaExibirNivel).
[, $produtos] = pedirJson('est', 'ordens', 'lista/produtos', 'pagina=1', permissoes: array(171), banco: new BancoFalso());
exigir(($produtos['pedeFiltro'] ?? false) === true, 'os produtos pedem filtro (grid.php:1604)');
$banco = new BancoFalso();
[, $produtos] = pedirJson('est', 'ordens', 'lista/produtos', 'pagina=1&T224_Id=900', permissoes: array(171), banco: $banco);
$basicas = array('OC', 'Emissão', 'Fornecedor', 'Código', 'Sub-item', 'Cód. fornec.', 'Produto', 'UN', 'Estoque', 'Qtde', 'Unitário', 'Total', 'Entrega dias', 'Observação');
exigir(array_column($produtos['colunas'], 'rotulo') === array_merge($basicas, array('%DIFAL ICMS', 'Calcular DIFAL', 'Status', 'Pedidos', 'Locação')), 'os produtos sem a alcada 4: ' . json_encode(array_column($produtos['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'FROM T225') && str_contains($sql, 'T224_C004_Id = 3') && str_contains($sql, 'GROUP BY T225_Id'), 'os produtos da empresa: ' . $sql);
$custo = array('ICMS R$', 'IPI R$', 'ST R$', 'Frete R$', 'Finan R$', 'Custo cot.', 'IPV', 'Preço venda', 'Custo médio', 'CFOP', 'NCM', 'Origem',
    '%IPI', '%ICM', '% Red', '% Frete', '% Finan', 'ST', 'ICMS IE', 'ICMS Int', 'MVA', 'Ajustada');
$bases = array('Base ST', 'Base IPI', 'Base ICMS', 'Num. ped.', 'Item ped.');
[, $produtos] = pedirJson('est', 'ordens', 'lista/produtos', 'pagina=1&T224_Id=900', permissoes: array(171), banco: new BancoFalso(), hardness: array('nivelAlcada' => 4));
exigir(array_column($produtos['colunas'], 'rotulo') === array_merge($basicas, $custo, array('%DIFAL ICMS', 'Calcular DIFAL'), $bases, array('Status', 'Pedidos', 'Locação')), 'os produtos com a alcada 4: ' . json_encode(array_column($produtos['colunas'], 'rotulo')));

// O histórico de status da OC (est016GridHistorico, grid.php:1405-1513).
$banco = (new BancoFalso())->quando('FROM T228', array(array('T228_Data' => '2026-11-03 10:00:00', 'C007_Primeiro_Nome' => 'ANA', 'T228_Descricao' => 'Liberada', 'T228_Observacao' => '')));
[$status, $historico] = pedirJson('est', 'ordens', 'consulta/historico', 'id=900', permissoes: array(171), banco: $banco);
exigir($status === 200 && $historico === array('historico' => array(array('data' => '2026-11-03 10:00:00', 'usuario' => 'ANA', 'descricao' => 'Liberada', 'observacao' => ''))), 'o historico: ' . $status . ' ' . json_encode($historico));
exigir(str_contains($banco->ultima('FROM T228'), "WHERE T228_T224_Id = '900' AND T224_C004_Id = '3'") && str_contains($banco->ultima('FROM T228'), 'ORDER BY T228_Data, T228_Id DESC'), 'o historico da OC: ' . $banco->ultima('FROM T228'));
[$status] = pedirJson('est', 'ordens', 'consulta/historico', 'id=x', permissoes: array(171), banco: $banco);
exigir($status === 404, 'OC invalida: ' . $status);
[$status] = pedirJson('est', 'ordens', 'consulta/historico', 'id=900', permissoes: array(), banco: $banco);
exigir($status === 403, 'sem a 171 nao le o historico: ' . $status);

// A faixa do S.R.M.
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 171), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Ordem Compra' => '/fx/est/ordens/'), 'a faixa do S.R.M.: ' . json_encode($srm['abas'] ?? null));

// Na visão do fornecedor: as ordens e os produtos do srm001, sem o filtro de vendedor.
$banco = (new BancoFalso())->quando('FROM D024 WHERE', array(array('1' => '1')))->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
[$status, $doFornecedor] = pedirJson('est', 'srm', 'filha/ordens/55', 'pagina=1', permissoes: array(181, 171), banco: $banco);
exigir($status === 200, 'as ordens do fornecedor: ' . $status . ' ' . json_encode($doFornecedor));
exigir(array_column($doFornecedor['colunas'], 'rotulo') === array(
    'OC', 'Cot', 'Emissão', 'Cód.', 'Razão social', 'Contato', 'UF', 'CFOP', 'Produtos', 'IPI', 'ICMS', 'ST', 'Valor total', 'Valor pend.',
    '%Receb', 'Status', 'Data status', 'NF', 'Comprador', 'Analista', 'Data análise', 'Transportadora',
), 'as colunas do srm001GridOrdensCompraFornecedor: ' . json_encode(array_column($doFornecedor['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T224_D024_Id = '55'") && str_contains($sql, 'T224_C004_Id = 3') && str_contains($sql, 'T224_T224_Id_Agrupado') && !str_contains($sql, 'comprador.C007_Id ='), 'do fornecedor, sem o vendedor: ' . $sql);

$banco = (new BancoFalso())->quando('FROM D024 WHERE', array(array('1' => '1')));
[$status, $produtosDoFornecedor] = pedirJson('est', 'srm', 'filha/produtosdasordens/55', 'pagina=1', permissoes: array(181, 171), banco: $banco);
exigir($status === 200 && array_column($produtosDoFornecedor['colunas'], 'rotulo') === $basicas, 'os produtos do fornecedor: ' . $status . ' ' . json_encode(array_column($produtosDoFornecedor['colunas'] ?? array(), 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T224_D024_Id = '55'") && str_contains($sql, 'T224_C004_Id = 3'), 'os produtos do fornecedor: ' . $sql);
[, $produtosDoFornecedor] = pedirJson('est', 'srm', 'filha/produtosdasordens/55', 'pagina=1', permissoes: array(181, 171), banco: $banco, hardness: array('nivelAlcada' => 4));
exigir(array_column($produtosDoFornecedor['colunas'], 'rotulo') === array_merge($basicas, $custo, $bases), 'os produtos do fornecedor com a alcada 4: ' . json_encode(array_column($produtosDoFornecedor['colunas'], 'rotulo')));

[$status] = pedirJson('est', 'srm', 'filha/ordens/55', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 403, 'sem a 171 nao le as ordens do fornecedor: ' . $status);
$banco = (new BancoFalso())->quando('FROM D024', array(array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO')));
[, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181, 171), banco: $banco);
exigir(array_column($fornecedor['listas'], 'rotulo') === array('Ordens', 'Produtos das ordens'), 'as listas do fornecedor: ' . json_encode($fornecedor['listas']));

echo "ok\n";
