<?php

// Notas fiscais recebidas (est/notasrecebidas), só leitura: a lista do est004GridNotasFiscaisRecebidas
// e a aba Produtos do est004GridNotasFiscaisRecebidasProdutos (src/hardness3/prog/est/est004/grid.php).
// Entra na faixa do S.R.M. e filtra pelo fornecedor para a visão dele.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('est', 'notasrecebidas', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 21 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T013', array(array(
        'T013_Id' => '900', 'T013_Flag_Estoque_Finalizado' => 'S', 'T013_Numero_Controle' => '12', 'T013_Numero_Nota_Fiscal' => '4521',
        'OC' => '77', 'Comprador' => 'CARLA', 'T013_Data_Emissao' => '2026-11-03', 'T013_Data_Entrada' => '2026-11-05',
        'T013_Data_Entrada_Estoque' => '2026-11-05', 'T013_Data_Financeiro' => '2026-11-06', 'D024_Id' => '55',
        'D024_Nome_Empresa' => 'ACO FORTE LTDA', 'D018_UF' => 'SC', 'Tipo' => 'NF-e', 'D006_Codigo_CFOP' => '1102',
        'T013_Valor_Total' => '1500.5', 'T013_Valor_Total_Produtos' => '1400', 'T013_Valor_ICMS_Substituicao' => '0',
        'T013_Valor_Frete' => '100.5', 'T013_Valor_Total_IPI' => '0', 'T013_Valor_Total_ICMS' => '168',
        'T013_Chave_Acesso_Nfe' => '4226', 'T013_Numero_Protocolo_Nfe' => '1426', 'T013_Retorno_Nfe' => 'Autorizado',
        'T013_Flag_Financeiro_Finalizado' => 'S', 'T013A_Flag_Destaca_Frete_SPED' => 'N',
    )));
[$status, $lista] = pedirJson('est', 'notasrecebidas', '', 'pagina=1', permissoes: array(21), banco: $banco);
exigir($status === 200, 'com a 21 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array(
    'Id', 'Recebido', 'Contr', 'N.F.', 'OC', 'Comprador', 'Emissão', 'Entrada', 'Estoque', 'Financeiro', 'Código', 'Fornecedor',
    'UF', 'Tipo', 'CFOP', 'Total', 'Produtos', 'ICMS ST', 'Frete', 'IPI', 'ICMS', 'Chave acesso', 'Protocolo NF-e', 'Retorno SEFAZ',
    'Destaca frete no SPED',
), 'as colunas do est004GridNotasFiscaisRecebidas, sem as de acao: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir($lista['linhas'][0]['chave'] === '900' && $lista['linhas'][0]['celulas'][6] === '03/11/2026' && $lista['linhas'][0]['celulas'][15] === '1.500,50', 'a linha vem pronta: ' . json_encode($lista['linhas'][0]));
exigir(str_contains($banco->ultima('fx_totais'), 'SUM(fx_total_5)'), 'o rodape soma os seis valores (grid.php:220-229): ' . $banco->ultima('fx_totais'));
exigir($lista['incluir']['permitido'] === false, 'sem a C029 189 a escrita recusa (T013.php:45): ' . json_encode($lista['incluir']));
exigir(array_column($lista['abas'] ?? array(), 'rotulo', 'id') === array('' => 'Notas fiscais', 'produtos' => 'Produtos', 'internos' => 'Recebimentos internos', 'emails' => 'Recebidas por e-mail'), 'a aba Produtos: ' . json_encode($lista['abas'] ?? null));

$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T013_C004_Id = 3'), 'so a empresa da sessao (grid.php:107)');
exigir(!str_contains($sql, 'Comprador.C007_Id ='), 'quem nao e vendedor nem supervisor ve todas: ' . $sql);
exigir(str_contains($sql, 'GROUP BY T013_Id'), 'uma nota por linha');

// O vendedor (V) vê as notas dele; o supervisor (S), as dele e da equipe; nota sem comprador, todos (grid.php:108).
$banco = (new BancoFalso())->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
pedirJson('est', 'notasrecebidas', '', 'pagina=1', permissoes: array(21), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), '(Comprador.C007_Id = 7 OR Comprador.C007_Id IS NULL OR Comprador.C007_Id = 0)'), 'o vendedor: ' . $banco->ultima('LIMIT'));
$banco = (new BancoFalso())->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'S')));
pedirJson('est', 'notasrecebidas', '', 'pagina=1', permissoes: array(21), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), '(Supervisor.C007_Id = 7 OR Comprador.C007_Id = 7 OR Comprador.C007_Id IS NULL'), 'o supervisor: ' . $banco->ultima('LIMIT'));

// Filtro obrigatório só com a C031 obrigatorioFiltroTelaTransicao = S (grid.php:22).
$banco = new BancoFalso();
pedirJson('est', 'notasrecebidas', '', 'pagina=1', permissoes: array(21), banco: $banco, hardness: array('C031' => array('obrigatorioFiltroTelaTransicao' => 'S')));
exigir($banco->ultima('FROM T013') === '', 'com a C031 S nao le sem filtro');

// O filtro do fornecedor, para a visão dele no S.R.M. (srm001GridNotasRecebidasFornecedor: D024_Id = fornecedor).
$banco = new BancoFalso();
pedirJson('est', 'notasrecebidas', '', 'pagina=1&T013_D024_Id=55', permissoes: array(21), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'T013_D024_Id = 55'), 'filtra pelo fornecedor: ' . $banco->ultima('LIMIT'));

// A aba Produtos: T014 da empresa, filtro obrigatório (grid.php:1474).
$banco = (new BancoFalso())->quando('FROM T014', array(array(
    'T014_Id' => '5', 'T013_Id' => '900', 'T013_Data_Emissao' => '2026-11-03', 'T013_Numero_Nota_Fiscal' => '4521',
    'D024_Nome_Empresa' => 'ACO FORTE LTDA', 'T014_Codigo_Produto' => 'AF-1', 'D001_Codigo_Produto' => 'P1',
    'D001_Descricao_Produto' => 'PARAFUSO', 'T014_Descricao_Produto' => 'PARAF 1/4', 'D082_Marca' => 'GERDAU', 'D037_Unidade' => 'UN',
    'T014_Classificacao_Fiscal' => '73181500', 'D006_Codigo_CFOP' => '1102', 'T014_Quantidade' => '10', 'T014_Valor_Custo_Unitario' => '1.5',
    'T014_Valor_Total_Custo' => '15', 'T014_Valor_Total_Desconto' => '0', 'T014_Valor_ICMS_Substituicao' => '0', 'T014_Valor_Frete' => '0',
    'T014_Valor_IPI' => '0', 'T014_Valor_ICMS' => '1.8', 'T014_Aliquota_ICMS' => '12', 'T014_Percentual_Reducao_ICMS' => '0',
    'T014_Aliquota_IPI' => '0', 'T224_Id' => '77',
)));
[$status, $produtos] = pedirJson('est', 'notasrecebidas', 'lista/produtos', 'pagina=1&T013_D024_Id=55', permissoes: array(21), banco: $banco);
exigir($status === 200, 'a aba Produtos le: ' . json_encode($produtos));
exigir(array_column($produtos['colunas'], 'rotulo') === array(
    'Emissão', 'NF', 'Fornecedor', 'Cód forn', 'Nosso cód', 'Descrição', 'Descrição fornecedor', 'Marca', 'UN', 'NCM', 'CFOP',
    'Qte', 'Preço', 'Total', 'Desconto', 'ICMS ST', 'Frete', 'IPI', 'ICMS', 'Aliq. ICMS', 'Red. ICMS', 'Aliq. IPI', 'OC',
), 'as colunas dos produtos: ' . json_encode(array_column($produtos['colunas'], 'rotulo')));
exigir($produtos['linhas'][0]['celulas'][11] === '10,000' && $produtos['linhas'][0]['celulas'][12] === '1,500000', 'quantidade com 3 casas e preco com 6: ' . json_encode($produtos['linhas'][0]['celulas']));
$sql = $banco->ultima('FROM T014');
exigir(str_contains($sql, 'T013_C004_Id = 3') && str_contains($sql, 'T013_D024_Id = 55'), 'da empresa e do fornecedor: ' . $sql);
$banco = new BancoFalso();
pedirJson('est', 'notasrecebidas', 'lista/produtos', 'pagina=1', permissoes: array(21), banco: $banco);
exigir($banco->ultima('FROM T014') === '', 'produtos sem filtro nao le a base');

// A faixa do S.R.M. aponta para as notas recebidas, só com a C029 21 (srm001TabGeral, tab.php:43-45).
$banco = new BancoFalso();
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 21), banco: $banco);
exigir(($srm['abas'] ?? null) === array(array('id' => '', 'rotulo' => 'Fornecedores'), array('id' => 'notas', 'rotulo' => 'Notas Fiscais Recebidas', 'rota' => '/fx/est/notasrecebidas/')), 'a faixa do S.R.M.: ' . json_encode($srm['abas'] ?? null));
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181), banco: new BancoFalso());
exigir(($srm['abas'] ?? null) === array(array('id' => '', 'rotulo' => 'Fornecedores')), 'sem a 21 a faixa nao mostra as notas: ' . json_encode($srm['abas'] ?? null));

// As notas na visão do fornecedor: a lista filha do S.R.M. com a grade do srm001GridNotasRecebidasFornecedor
// (srm001/grid.php:559-804), sem o filtro de vendedor do est004, comprador da OC e CFOP dos itens.
$banco = (new BancoFalso())
    ->quando('FROM D024 WHERE', array(array('1' => '1')))
    ->quando('FROM T013', array(array('T013_Id' => '900', 'Tipo_Documento' => 'NF', 'CFOP' => '1102,1403', 'T013_Valor_Total' => '10')));
[$status, $notas] = pedirJson('est', 'srm', 'filha/notas/55', 'pagina=1&T013_Data_Emissao[0]=01/11/2026&T013_Data_Emissao[1]=30/11/2026', permissoes: array(181, 21), banco: $banco);
exigir($status === 200, 'as notas do fornecedor: ' . $status . ' ' . json_encode($notas));
exigir(array_column($notas['colunas'], 'rotulo') === array(
    'Id', 'Recebido', 'Contr', 'N.F.', 'OC', 'Comprador', 'Emissão', 'Entrada', 'Estoque', 'Financeiro', 'Código', 'Fornecedor',
    'UF', 'Doc', 'CFOP', 'Total', 'Produtos', 'ICMS ST', 'Frete', 'IPI', 'ICMS', 'Chave acesso', 'Protocolo NF-e', 'Retorno SEFAZ',
), 'as colunas do srm001: ' . json_encode(array_column($notas['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T013_D024_Id = '55'") && str_contains($sql, 'T013_C004_Id = 3'), 'do fornecedor e da empresa: ' . $sql);
exigir(!str_contains($sql, 'Comprador.C007_Id') && !str_contains($sql, 'Supervisor'), 'o vendedor ve todas as notas do fornecedor, como no srm001: ' . $sql);
exigir(str_contains($sql, 'left join C007 on C007_Id=T224_C007_Id_Vendedor_Interno'), 'o comprador vem da OC (srm001/grid.php:610)');
[$status] = pedirJson('est', 'srm', 'filha/notas/55', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 403, 'sem a 21 nao le as notas do fornecedor: ' . $status);

// Os produtos da nota na visão do fornecedor (srm001GridNotasFiscaisRecebidasProdutosFornecedor, grid.php:1549).
$banco = (new BancoFalso())
    ->quando('FROM D024 WHERE', array(array('1' => '1')))
    ->quando('FROM T014', array(array('T014_Id' => '1', 'T014_Quantidade' => '10', 'T014_Valor_Custo_Unitario' => '1.5')));
[$status, $produtosFornecedor] = pedirJson('est', 'srm', 'filha/produtosdasnotas/55', 'pagina=1', permissoes: array(181, 21), banco: $banco);
exigir($status === 200, 'os produtos do fornecedor: ' . $status . ' ' . json_encode($produtosFornecedor));
exigir(array_column($produtosFornecedor['colunas'], 'rotulo') === array(
    'Emissão', 'NF', 'Fornecedor', 'Cód forn', 'Nosso cód', 'Descrição', 'Marca', 'UN', 'NCM', 'CFOP',
    'Qte', 'Preço', 'Total', 'Desconto', 'ICMS ST', 'Frete', 'IPI', 'ICMS', 'Aliq. ICMS', 'Red. ICMS', 'Aliq. IPI', 'OC',
), 'as colunas dos produtos do fornecedor: ' . json_encode(array_column($produtosFornecedor['colunas'] ?? array(), 'rotulo')));
$sql = $banco->ultima('FROM T014');
exigir(str_contains($sql, "T013_D024_Id = '55'") && str_contains($sql, 'T013_C004_Id = 3'), 'do fornecedor e da empresa: ' . $sql);
[$status] = pedirJson('est', 'srm', 'filha/produtosdasnotas/55', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 403, 'sem a 21 nao le os produtos do fornecedor: ' . $status);

// O cabeçalho diz que listas do fornecedor a pessoa abre.
$banco = (new BancoFalso())->quando('FROM D024', array(array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO')));
[, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181, 21), banco: $banco);
exigir($fornecedor['listas'] === array(
    array('id' => 'notas', 'rotulo' => 'Notas Recebidas', 'rota' => '/fx/est/srm/filha/notas/55/'),
    array('id' => 'produtosdasnotas', 'rotulo' => 'Produtos das notas', 'rota' => '/fx/est/srm/filha/produtosdasnotas/55/'),
    array('id' => 'xml', 'rotulo' => 'Recebidas por e-mail', 'rota' => '/fx/est/srm/filha/xml/55/'),
), 'as listas do fornecedor: ' . json_encode($fornecedor['listas'] ?? null));
[, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181), banco: $banco);
exigir($fornecedor['listas'] === array(), 'sem a 21 nenhuma lista de notas');

echo "ok\n";
