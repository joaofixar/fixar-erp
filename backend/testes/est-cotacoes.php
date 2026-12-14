<?php

// Cotações de compra (est/cotacoes), só leitura: a lista do est015GridPrincipalOrcamentos, a aba
// Canceladas (est015GridPrincipalOrcamentosCancelados) e a aba Produtos (est015GridPrincipalProdutos),
// em src/hardness3/prog/est/est015/grid.php. Entra na faixa do S.R.M. (C029 170, srm001/tab.php:44-46);
// na visão do fornecedor, as listas filhas seguem o srm001GridCotacoesFornecedor e o
// srm001GridProdutosCotacaoFornecedor (srm001/grid.php:8-312 e 948-1221).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('est', 'cotacoes', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 170 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T218', array(array('T218_Id' => '700', 'T218_Grupo' => '3', 'T218_Data_Emissao' => '2026-11-03', 'T218_Valor_Total' => '2500')));
[$status, $lista] = pedirJson('est', 'cotacoes', '', 'pagina=1', permissoes: array(170), banco: $banco);
exigir($status === 200, 'com a 170 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array(
    'Grupo', 'Cot', 'Emissão', 'Cód.', 'Fornecedor', 'Contato', 'UF', 'CFOP', 'Itens', 'Produtos', 'IPI', 'ICMS', 'ST', 'Total',
    'Mail', 'O.C.', 'NF', 'Retorno link', 'Comprador', 'Orçamento',
), 'as colunas do est015GridPrincipalOrcamentos, sem as de acao: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$linha = $lista['linhas'][0];
exigir($linha['chave'] === '700' && $linha['celulas'][2] === '03/11/2026' && $linha['celulas'][13] === '2.500,00', 'a linha vem pronta: ' . json_encode($linha));
exigir($lista['incluir']['permitido'] === false, 'incluir cotacao ainda e no Hardness');
exigir(array_column($lista['abas'] ?? array(), 'rotulo', 'id') === array('' => 'Cotações', 'canceladas' => 'Canceladas', 'produtos' => 'Produtos'), 'as abas: ' . json_encode($lista['abas'] ?? null));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T218_C004_Id = 3') && str_contains($sql, 'GROUP BY T218_Id'), 'da empresa (grid.php:113): ' . $sql);
exigir(!str_contains($sql, 'Comprador.C007_Id ='), 'quem nao e vendedor nem supervisor ve todas: ' . $sql);
exigir(!isset($lista['pedeFiltro']), 'sem a C031 o filtro nao e obrigatorio');

// O vendedor (V) vê as dele, o supervisor (S) as dele e da equipe (grid.php:114); aqui sem a exceção do sem comprador.
$banco = (new BancoFalso())->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
pedirJson('est', 'cotacoes', '', 'pagina=1', permissoes: array(170), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'Comprador.C007_Id = 7') && !str_contains($banco->ultima('LIMIT'), 'IS NULL'), 'o vendedor: ' . $banco->ultima('LIMIT'));
$banco = (new BancoFalso())->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'S')));
pedirJson('est', 'cotacoes', 'lista/produtos', 'pagina=1&T218_Id=700', permissoes: array(170), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), '(Supervisor.C007_Id = 7 OR Comprador.C007_Id = 7)'), 'o supervisor nos produtos: ' . $banco->ultima('LIMIT'));

$banco = new BancoFalso();
pedirJson('est', 'cotacoes', '', 'pagina=1', permissoes: array(170), banco: $banco, hardness: array('C031' => array('obrigatorioFiltroTelaTransicao' => 'S')));
exigir($banco->ultima('FROM T218') === '', 'com a C031 obrigatorioFiltroTelaTransicao S nao le sem filtro (grid.php:24)');

// Canceladas: o total por motivo (grid.php:1406-1508).
$banco = (new BancoFalso())->quando('FROM T218', array(array('Total' => '4', 'D047_Descricao_Motivo' => 'PRECO', 'Valor_Total' => '900')));
[$status, $canceladas] = pedirJson('est', 'cotacoes', 'lista/canceladas', 'pagina=1', permissoes: array(170), banco: $banco);
exigir($status === 200 && array_column($canceladas['colunas'], 'rotulo') === array('Cotações', 'Motivo', 'Valor total'), 'as canceladas: ' . $status . ' ' . json_encode($canceladas));
exigir($canceladas['linhas'][0]['celulas'][2] === '900,00', 'o valor das canceladas: ' . json_encode($canceladas['linhas'][0]));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T218_Flag_Perdido = 'S'") && str_contains($sql, 'GROUP BY T218_D047_Id') && str_contains($sql, 'T218_C004_Id = 3'), 'canceladas da empresa por motivo: ' . $sql);

// Produtos: filtro obrigatório (grid.php:1666).
[, $produtos] = pedirJson('est', 'cotacoes', 'lista/produtos', 'pagina=1', permissoes: array(170), banco: new BancoFalso());
exigir(($produtos['pedeFiltro'] ?? false) === true, 'os produtos pedem filtro');
$banco = new BancoFalso();
[, $produtos] = pedirJson('est', 'cotacoes', 'lista/produtos', 'pagina=1&T218_Id=700', permissoes: array(170), banco: $banco);
exigir(array_column($produtos['colunas'], 'rotulo') === array(
    'Cot', 'OC', 'Emissão', 'Cód', 'Fornecedor', 'Produto', 'Descrição produto', 'Marca', 'Quant', 'Preço', 'Total', 'Entrega', 'Custo',
    'IPV', 'Venda', 'Médio', 'ICMS R$', 'IPI R$', 'ST R$', 'Frete R$', 'Finan R$', 'Comprador', 'NCM', '%IPI', '%ICM', '%Frete',
    '%Finan', 'ST', '%ICMS IE', '%ICMS Int', 'MVA', 'Ajustada', '%DIFAL ICMS', 'Calcular DIFAL', 'Vendedor', 'Pedido venda',
), 'as colunas dos produtos: ' . json_encode(array_column($produtos['colunas'], 'rotulo')));
exigir(str_contains($banco->ultima('LIMIT'), 'FROM T219') && str_contains($banco->ultima('LIMIT'), 'T218_C004_Id = 3'), 'os produtos da empresa: ' . $banco->ultima('LIMIT'));

// A faixa do S.R.M.
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 170), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Cotação Compra' => '/fx/est/cotacoes/'), 'a faixa do S.R.M.: ' . json_encode($srm['abas'] ?? null));

// Na visão do fornecedor: as cotações e os produtos, sem o filtro de vendedor.
$banco = (new BancoFalso())->quando('FROM D024 WHERE', array(array('1' => '1')))->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
[$status, $doFornecedor] = pedirJson('est', 'srm', 'filha/cotacoes/55', 'pagina=1&T218_Id=700', permissoes: array(181, 170), banco: $banco);
exigir($status === 200, 'as cotacoes do fornecedor: ' . $status . ' ' . json_encode($doFornecedor));
exigir(array_column($doFornecedor['colunas'], 'rotulo') === array(
    'Cot', 'Emissão', 'Cod.', 'Fornecedor', 'Contato', 'UF', 'CFOP', 'Itens', 'Produtos', 'IPI', 'ICMS', 'ST', 'Total', 'O.C.', 'NF',
    'Fornecedor finalizou', 'Comprador', 'Orçamento',
), 'as colunas do srm001GridCotacoesFornecedor: ' . json_encode(array_column($doFornecedor['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T218_D024_Id = '55'") && str_contains($sql, 'T218_C004_Id = 3') && !str_contains($sql, 'Comprador.C007_Id ='), 'do fornecedor, sem o vendedor: ' . $sql);
[, $semFiltro] = pedirJson('est', 'srm', 'filha/cotacoes/55', 'pagina=1', permissoes: array(181, 170), banco: $banco);
exigir(!isset($semFiltro['pedeFiltro']), 'o fornecedor da filha vale como filtro (framework/src/Tela.php:27)');

$banco = (new BancoFalso())->quando('FROM D024 WHERE', array(array('1' => '1')));
[$status, $produtosDoFornecedor] = pedirJson('est', 'srm', 'filha/produtosdascotacoes/55', 'pagina=1', permissoes: array(181, 170), banco: $banco);
exigir($status === 200 && !isset($produtosDoFornecedor['pedeFiltro']), 'os produtos do fornecedor sem filtro obrigatorio: ' . $status);
exigir(array_column($produtosDoFornecedor['colunas'], 'rotulo') === array(
    'Cot', 'OC', 'Emissão', 'Cód', 'Fornecedor', 'Produto', 'Descrição produto', 'Marca', 'Quant', 'Preço', 'Total', 'Entrega', 'Custo',
    'IPV', 'Venda', 'Médio', 'ICMS R$', 'IPI R$', 'ST R$', 'Frete R$', 'Finan R$', 'Comprador', 'NCM', '%IPI', '%ICM', '%Frete',
    '%Finan', 'ST', '%ICMS IE', '%ICMS Int', 'MVA', 'Ajustada',
), 'as colunas do srm001GridProdutosCotacaoFornecedor: ' . json_encode(array_column($produtosDoFornecedor['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T218_D024_Id = '55'") && str_contains($sql, 'T218_C004_Id = 3'), 'os produtos do fornecedor, na empresa da sessao: ' . $sql);

[$status] = pedirJson('est', 'srm', 'filha/cotacoes/55', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 403, 'sem a 170 nao le as cotacoes do fornecedor: ' . $status);
$banco = (new BancoFalso())->quando('FROM D024', array(array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO')));
[, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181, 170), banco: $banco);
exigir(array_column($fornecedor['listas'], 'rotulo') === array('Cotações', 'Produtos das cotações'), 'as listas do fornecedor: ' . json_encode($fornecedor['listas']));

echo "ok\n";
