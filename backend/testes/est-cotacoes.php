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
exigir($lista['incluir']['permitido'] === true, 'a cotacao se inclui pelo framework (ticket 17)');
exigir(array_column($lista['abas'] ?? array(), 'rotulo', 'id') === array('' => 'Cotações', 'canceladas' => 'Canceladas', 'produtos' => 'Produtos'), 'as abas: ' . json_encode($lista['abas'] ?? null));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T218_C004_Id = 3') && str_contains($sql, 'GROUP BY T218_Id'), 'da empresa (grid.php:113): ' . $sql);
exigir(!str_contains($sql, 'Comprador.C007_Id ='), 'quem nao e vendedor nem supervisor ve todas: ' . $sql);
exigir(!isset($lista['pedeFiltro']), 'sem a C031 o filtro nao e obrigatorio');

// O vendedor (V) vê as dele, o supervisor (S) as dele e da equipe (grid.php:114); aqui sem a exceção do sem comprador.
// A contagem por status acima da grade (modelo F), com o rótulo e o tom de cada status.
$banco = (new BancoFalso())->quando('fx_contar', array(array('fx_valor' => 'P', 'fx_quantos' => '4'), array('fx_valor' => 'C', 'fx_quantos' => '1')));
[, $lista] = pedirJson('est', 'cotacoes', '', 'pagina=1', permissoes: array(170), banco: $banco);
exigir(($lista['contagem']['valores'] ?? null) === array(array('valor' => 'P', 'rotulo' => 'Pendente', 'quantidade' => 4, 'tom' => 'info'), array('valor' => 'C', 'rotulo' => 'Cancelado', 'quantidade' => 1, 'tom' => 'apagado')),
    'a contagem por status: ' . json_encode($lista['contagem'] ?? null));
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


// O cabeçalho da cotação (est015FormOrcamento, form.php:146-411), ticket 17 parte 1.
[$status] = pedirJson('est', 'cotacoes', 'form', permissoes: array());
exigir($status === 403, 'sem a C029 170 nao abre a ficha: ' . $status);
$banco = (new BancoFalso())->quando('FROM D013', array(array('D013_Id' => '31', 'texto' => 'ANA - 11 - 5555')));
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', permissoes: array(170), banco: $banco);
exigir($status === 200 && array_column($ficha['campos'], 'id') === array(
    'T218_Flag_Destino_Produto', 'T218_D024_Id', 'T218_Data_Emissao', 'T218_Flag_Acp', 'T218_D013_Id', 'T218_D006_Id', 'T218_C007_Id_Vendedor_Interno',
    'T218_Prazo_Entrega', 'T218_Forma_Pagamento', 'T218_Flag_Frete', 'T218_D022_Id', 'T218_Valor_Frete', 'T218_D036_Id', 'T218_Data_Finalizado_Fornecedor',
    'T218_Observacao', 'T218_Observacao_Pagamento', 'T218A_Hora_Emissao', 'T218_Valor_Total_Produtos_Sem_Desconto', 'T218_Valor_Desconto', 'T218_Valor_Total_Produtos',
    'T218_Valor_ST', 'T218_Valor_Total_IPI', 'T218_Valor_Total_ICMS', 'T218_Valor_Total_Servicos', 'T218_Valor_Despesas_Acessorias',
    'T218_Valor_Total_Agregados', 'T218_Valor_Troca', 'T218_Peso_Total', 'T218_Valor_Total',
), 'os campos do layout do legado (form.php:111) e os totais (form.php:1651): ' . $status . ' ' . json_encode(array_column($ficha['campos'] ?? array(), 'id')));
$totais = array_filter($ficha['campos'], static fn (array $campo): bool => in_array($campo['id'], array('T218_Valor_Total_Produtos_Sem_Desconto', 'T218_Valor_Desconto', 'T218_Valor_Total_Produtos', 'T218_Valor_ST', 'T218_Valor_Total_IPI', 'T218_Valor_Total_ICMS', 'T218_Valor_Total_Servicos', 'T218_Valor_Despesas_Acessorias', 'T218_Valor_Total_Agregados', 'T218_Valor_Troca', 'T218_Peso_Total', 'T218_Valor_Total'), true));
exigir(count($totais) === 12 && array_filter($totais, static fn (array $campo): bool => empty($campo['somenteLeitura'])) === array(), 'os totais so leitura: ' . json_encode($totais));

$cabecalho = array(
    'T218_Flag_Destino_Produto' => '2', 'T218_D024_Id' => '55', 'T218_Data_Emissao' => '15/12/2026', 'T218_Flag_Acp' => '6', 'T218_D013_Id' => '31',
    'T218_D006_Id' => '12', 'T218_C007_Id_Vendedor_Interno' => '7', 'T218_Prazo_Entrega' => '10 dias', 'T218_Forma_Pagamento' => '28 ddl',
    'T218_Flag_Frete' => '0', 'T218_D022_Id' => '', 'T218_Valor_Frete' => '0,00', 'T218_D036_Id' => '', 'T218_Data_Finalizado_Fornecedor' => '',
    'T218_Observacao' => '', 'T218_Observacao_Pagamento' => '', 'T218A_Hora_Emissao' => '10:00:00',
);
$banco = (new BancoFalso(array(array('existe' => '1'))))
    ->quando('FROM D013', array(array('D013_Id' => '31', 'texto' => 'ANA')))
    ->quando('MAX(T218_Grupo)', array(array('grupo' => '41')));
[$status, $resposta, $banco] = pedirJson('est', 'cotacoes', 'form', post: $cabecalho, envio: true, permissoes: array(170), banco: $banco, hardness: array('C031' => array('comprasCalcularST' => 'S')));
exigir($status === 200 && ($resposta['ok'] ?? false) === true, 'inclui: ' . json_encode($resposta));
exigir(str_starts_with($banco->passos[0] ?? '', 'INSERT INTO T218 '), 'grava a T218: ' . ($banco->passos[0] ?? ''));
$depois = implode("\n", array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE T218 LEFT JOIN D024')));
foreach (array('T218_C004_Id = 3', 'T218_Nome_Cliente = D024_Nome_Empresa', 'T218_Grupo = 42', "T218_Flag_Calcular_ST = 'S'", "T218_Flag_Calcular_IPI = 'N'", "T218_Pgto_Parcelas = IF(COALESCE(D024_Quantidade_Parcelas, '') NOT IN ('', '0')") as $trecho) {
    exigir(str_contains($depois, $trecho), 'depois de incluir (form.php:374-411) sem ' . $trecho . ': ' . $depois);
}
[, $resposta] = pedirJson('est', 'cotacoes', 'form', post: array('T218_D024_Id' => '', 'T218_D013_Id' => '') + $cabecalho, envio: true, permissoes: array(170), banco: new BancoFalso(array(array('existe' => '1'))));
exigir(isset($resposta['erros']['T218_D024_Id'], $resposta['erros']['T218_D013_Id']), 'fornecedor e contato sao obrigatorios (T218.php:28-55): ' . json_encode($resposta));

// A edição: só a cotação da empresa; totaliza e acerta o status (T218.php:72-122).
$daEmpresa = static fn (string $ligados = '0'): BancoFalso => (new BancoFalso(array(array('existe' => '1'))))
    ->quando('AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando('AS ligados', array(array('T218_Valor_Frete' => '0.00', 'ligados' => $ligados)))
    ->quando('FROM D013', array(array('D013_Id' => '31', 'texto' => 'ANA')))
    ->quando('SELECT T219_Id FROM T219', array(array('T219_Id' => '81'), array('T219_Id' => '82')));
[$status, $resposta, $banco] = pedirJson('est', 'cotacoes', 'form', query: 'acaoId=700', post: $cabecalho, envio: true, permissoes: array(170), banco: $daEmpresa());
exigir($status === 200 && ($resposta['ok'] ?? false) === true, 'altera: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array("CALL T219_Gravar_Totalizacao('81')", "CALL T219_Gravar_Totalizacao('82')", "CALL T218_Gravar_Totalizacao_3('700')", "IF(T218_Flag_Perdido = 'S', 'C', IF(EXISTS(SELECT 1 FROM T224") as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de alterar sem ' . $trecho . ': ' . $passos);
}
[, $resposta] = pedirJson('est', 'cotacoes', 'form', query: 'acaoId=700', post: array('T218_Valor_Frete' => '50,00') + $cabecalho, envio: true, permissoes: array(170), banco: $daEmpresa('2'));
exigir(($resposta['erros']['T218_Valor_Frete'] ?? '') === Fx\Prog\Est\Cotacoes\Regras::FRETE_COM_ITENS, 'frete com itens de venda segue no Hardness: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'cotacoes', 'form', query: 'acaoId=700', post: array('T218_Valor_Frete' => '50,00') + $cabecalho, envio: true, permissoes: array(170), banco: $daEmpresa());
exigir(($resposta['ok'] ?? false) === true, 'sem itens de venda o frete muda: ' . json_encode($resposta));
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'form', query: 'acaoId=700', post: $cabecalho, envio: true, permissoes: array(170), banco: (new BancoFalso(array(array('existe' => '1'))))->quando('AND T218_C004_Id = 3', array()));
exigir(($resposta['ok'] ?? null) !== true && $banco->passos === array(), 'cotacao de outra empresa nao grava: ' . json_encode($resposta));

echo "ok\n";
