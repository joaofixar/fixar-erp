<?php

// Compras de estoque do S.R.M. (est/comprasestoque), só leitura: os modelos M1 a M4 do
// srm001TabComprasEstoqueModelos (src/hardness3/prog/srm/srm001/tab.php:303-311), que são as grades
// est009GridComprasEstoque, ...Modelo2, ...Modelo3 e ...Empresas (src/hardness3/prog/est/est009/grid.php).
// Só a C029 94 vê (srm001/tab.php:128).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('est', 'comprasestoque', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 94 nao le: ' . $status);

$m1 = array(
    'C', 'Código', 'Descrição', 'Sub-item', 'Marca', 'TP', 'UN', 'Sugestão', 'Emergência', 'Qtde comprar', 'Cotar', 'Embalagem',
    'Compra mínima', 'Estq. físico', 'Estq. loja', 'Estq. líquido', 'Estq. fora', 'Estq. similar', 'Qtde OC', 'Estq. tabela',
    'Estq. mínimo', 'Vendido', 'Freq.', 'Clientes', 'Freq. mês', 'Qtde últ. NF', 'Preço NF', 'Dias NF', 'NF',
    'Data NF', 'NF fornecedor', 'Meses MMF', 'Meses compra', 'Meses reposição', 'Últ. venda', 'Dias venda', 'Comprador',
    'Locação', 'Especificações', 'Não comprar',
);

// M1: pede filtro (grid.php:14-15).
$banco = new BancoFalso();
[$status, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1', permissoes: array(94), banco: $banco);
exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && $banco->ultima('FROM D009') === '', 'o M1 pede filtro: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === $m1, 'as colunas do M1: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir(array_column($lista['abas'], 'rotulo', 'id') === array('' => 'M1', 'm2' => 'M2', 'm3' => 'M3', 'm4' => 'M4'), 'as abas: ' . json_encode($lista['abas']));
exigir($lista['incluir']['permitido'] === false && ($lista['incluir']['motivo'] ?? '') === 'A ficha só consulta. Marcar, calcular e gerar são comandos da lista.', 'so leitura: ' . json_encode($lista['incluir']));

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM D009', array(array('D009_Id' => '70', 'D001_Codigo_Produto' => 'P1', 'Cotar' => 'Sim')));
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1&D001_Codigo_Produto=P1', permissoes: array(94), banco: $banco);
exigir($lista['linhas'][0]['chave'] === '70' && $lista['linhas'][0]['celulas'][1] === 'P1' && $lista['linhas'][0]['celulas'][10] === 'Sim', 'a linha do M1: ' . json_encode($lista['linhas'][0] ?? null));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'D009_C004_Id = 3') && str_contains($sql, "D001_Flag_Ativo = 'S'") && str_contains($sql, "D009A_Flag_Pertence_Empresa != 'N'") && str_contains($sql, 'GROUP BY D009_Id'), 'o M1 da empresa (grid.php:151-155): ' . $sql);
exigir(str_contains($sql, "D001_Codigo_Produto LIKE '%P1%'"), 'o filtro de codigo: ' . $sql);
exigir(!str_contains($sql, 'D001_C004_Id'), 'sem SeparaProdutoPorEmpresa nao separa: ' . $sql);

// SeparaProdutoPorEmpresa (grid.php:25-29) e o máximo só quando o estoque mínimo e máximo não é calculado (grid.php:46).
$banco = new BancoFalso();
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1&D001_Codigo_Produto=P1', permissoes: array(94), banco: $banco, hardness: array('C031' => array('SeparaProdutoPorEmpresa' => 'S', 'calculaEstoqueMinimoMaximoProduto' => 'N')));
exigir(str_contains($banco->ultima('LIMIT'), 'IF(D001_C004_Id > 0, D001_C004_Id = 3, 1 = 1)'), 'separa o produto por empresa: ' . $banco->ultima('LIMIT'));
exigir(array_slice(array_column($lista['colunas'], 'rotulo'), 20, 2) === array('Estq. mínimo', 'Estq. máximo'), 'com o maximo nao calculado a coluna entra: ' . json_encode(array_column($lista['colunas'], 'rotulo')));

// O filtro por dias da última venda é expressão (grid.php:199).
$banco = new BancoFalso();
pedirJson('est', 'comprasestoque', '', 'pagina=1&datediff(curdate(),D009_Data_Ultima_Venda)=30', permissoes: array(94), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'datediff(curdate(),D009_Data_Ultima_Venda) = 30'), 'o filtro de dias: ' . $banco->ultima('LIMIT'));

// M2: as vendas dos três meses anteriores e do atual, a previsão de importação e a projeção dos próximos quatro.
$banco = new BancoFalso();
[$status, $m2] = pedirJson('est', 'comprasestoque', 'lista/m2', 'pagina=1&D001_Descricao_Produto=x', permissoes: array(94), banco: $banco);
$rotulos = array_column($m2['colunas'] ?? array(), 'rotulo');
// Os meses por mktime, outro caminho que o da tela (que parte do primeiro dia do mês).
$titulo = static fn (int $deslocamento): string => date('m/Y', mktime(0, 0, 0, (int) date('n') + $deslocamento, 1));
$venda = array_map(static fn (int $i): string => 'Venda ' . $titulo($i), array(-3, -2, -1, 0));
$previsao = array_map(static fn (int $i): string => 'Prev. ' . $titulo($i), array(0, 1, 2, 3));
$projecao = array_map(static fn (int $i): string => 'Proj. ' . $titulo($i), array(0, 1, 2, 3));
exigir($status === 200 && $rotulos === array_merge(
    array('Código', 'Descrição', 'Marca', 'Estq. físico', 'Estq. loja', 'Estq. líquido', 'Estq. fora', 'Estq. similar', 'Qtde OC', 'Estq. tabela'),
    $venda, array('Vendido'), $previsao, $projecao,
    array('Sugestão', 'Embalagem', 'Compra mínima', 'Qtde comprar', 'Cotar', 'Meses MMF'),
), 'as colunas do M2: ' . json_encode($rotulos));
$sql = $banco->ultima('LIMIT');
$inicio = date('Y-m-d', mktime(0, 0, 0, (int) date('n') - 3, 1));
exigir(str_contains($sql, "T007_Data_Emissao >= '" . $inicio . "'") && str_contains($sql, "T232_MesAno = '" . date('Y-m-01') . "'") && str_contains($sql, 'D009_C004_Id = 3'), 'os meses do M2 (grid.php:3303-3334): ' . $sql);

// M3: os itens dos pedidos de venda da empresa (est009GridComprasEstoqueModelo3, grid.php:4220-4386).
$banco = new BancoFalso();
[, $m3] = pedirJson('est', 'comprasestoque', 'lista/m3', 'pagina=1&T005_Id=10', permissoes: array(94), banco: $banco);
exigir(array_column($m3['colunas'], 'rotulo') === array('Pedido', 'Data emissão', 'Produto', 'Descrição', 'Marca', 'NCM', 'ST', 'CFOP', 'UN', 'Quantidade', 'Preço unitário', 'Preço total', '% ICMS', '% IPI', '% PIS', '% COFINS', 'MVA', 'ICMS R$', 'IPI R$', 'PIS R$', 'COFINS R$', 'ST R$', 'Vendedor'), 'as colunas do M3: ' . json_encode(array_column($m3['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "D006_Flag_Venda_Compra_Outros = 'V'") && str_contains($sql, 'T006_C004_Id = 3') && str_contains($sql, 'T005_T005_Id_Agrupado') && str_contains($sql, 'T005_Id = 10'), 'o M3 (grid.php:4274-4276): ' . $sql);

// M4: o produto em todas as empresas ativas (est009GridComprasEstoqueEmpresas, grid.php:766-1095).
$banco = new BancoFalso();
[, $m4] = pedirJson('est', 'comprasestoque', 'lista/m4', 'pagina=1&D001_Codigo_Produto=123', permissoes: array(94), banco: $banco);
$rotulos = array_column($m4['colunas'], 'rotulo');
$semVendido = array_values(array_diff($m1, array('Vendido')));
exigir($rotulos === array_merge(array_slice($semVendido, 0, 7), array('Empresa'), array_slice($semVendido, 7, 13), array('Vendido'), array_slice($semVendido, 20)), 'as colunas do M4 (grid.php:819-820): ' . json_encode($rotulos));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'D001_Codigo_Produto = 123') && str_contains($sql, "C004_Flag_Ativo = 'S'") && !str_contains($sql, 'D009_C004_Id = 3') && !str_contains($sql, 'D009A'), 'o M4 de todas as empresas (grid.php:896-899): ' . $sql);

// A faixa do S.R.M.
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 94), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Compras Estoque/Emergência' => '/fx/est/comprasestoque/'), 'a faixa do S.R.M.: ' . json_encode($srm['abas'] ?? null));
// O item aparece com a 94 ou a 95 (srm001/tab.php:55); só com a 95, abre a emergência.
$ambas = array('C031' => array('desabilitarCotacaoEmergencia' => 'N', 'desabilitarCompraEmergencia' => 'N'));
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 95), banco: new BancoFalso(), hardness: $ambas);
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Compras Estoque/Emergência' => '/fx/est/emergencia/'), 'so a 95: ' . json_encode($srm['abas'] ?? null));
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 95), banco: new BancoFalso(), hardness: array('C031' => array('desabilitarCompraEmergencia' => 'N')));
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Compras Estoque/Emergência' => '/fx/est/comprasemergencia/'), 'so a 95 sem a cotacao: ' . json_encode($srm['abas'] ?? null));
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 95), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array(), 'so a 95 com as duas desligadas: ' . json_encode($srm['abas'] ?? null));
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 94, 95), banco: new BancoFalso(), hardness: $ambas);
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Compras Estoque/Emergência' => '/fx/est/comprasestoque/'), 'a 94 e a 95: ' . json_encode($srm['abas'] ?? null));

// A emergência: a Cotação Emergência com Compras Emergência ao lado, sem M1 a M4.
[$status, $lista] = pedirJson('est', 'emergencia', '', 'pagina=1', permissoes: array(95), banco: new BancoFalso(), hardness: $ambas);
exigir($status === 200 && array_column($lista['abas'], 'rotulo', 'id') === array('' => 'Cotação Emergência', 'comprasemergencia' => 'Compras Emergência'), 'as abas da emergencia: ' . $status . ' ' . json_encode($lista['abas'] ?? $lista));
exigir(in_array('Cotar', array_column($lista['colunas'], 'rotulo'), true) && $lista['incluir']['permitido'] === false, 'a grade da cotacao, so leitura: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
[$status] = pedirJson('est', 'emergencia', '', 'pagina=1', permissoes: array(94), banco: new BancoFalso(), hardness: $ambas);
exigir($status === 403, 'sem a 95: ' . $status);

// Só lista: sem formulário a linha não abre janela ("Não encontrado") e a busca da barra
// procura no código, na referência e na descrição.
$banco = new BancoFalso();
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1&fx_busca=abroc', permissoes: array(94), banco: $banco);
exigir(($lista['edicao'] ?? '') === 'nenhuma', 'a tela so de lista nao abre a linha: ' . json_encode($lista['edicao'] ?? null));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "D001_Descricao_Produto LIKE '%abroc%'") && str_contains($sql, "D001_Codigo_Produto LIKE '%abroc%'"), 'a busca procura na descricao e no codigo: ' . $sql);

// O inspetor da linha mostra o que a própria grade traz.
$banco = (new BancoFalso())
    ->quando('FROM D009', array(array('D009_Id' => '70', 'D001_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'Cotar' => 'Sim')));
[$status, $inspetor] = pedirJson('est', 'comprasestoque', 'inspetor/70', 'aba=', permissoes: array(94), banco: $banco);
$resumo = array_column($inspetor['cabecalho']['resumo'] ?? array(), 'valor', 'rotulo');
exigir($status === 200 && ($inspetor['cabecalho']['titulo'] ?? '') !== '' && ($resumo['Código'] ?? '') === 'P1', 'o inspetor da linha: ' . json_encode($inspetor));

// Calcular, marcar e gerar a cotação ou a OC (est009/grid_func-ajax.php:267, 469, 876, 1045 e
// EST015.php:9329). A ficha continua sem incluir.
$comando = static fn (string $nome, array $post = array(), ?BancoFalso $b = null, array $permissoes = array(94), array $hardness = array()): array => pedirJson(
    'est', 'comprasestoque', 'comando/' . $nome, post: $post, envio: true, permissoes: $permissoes, banco: $b ?? new BancoFalso(), hardness: $hardness
);

[$status] = $comando('calcular', array('chaves' => array('70')), null, array());
exigir($status === 403, 'calcular sem a C029 94: ' . $status);

[, $vazio] = $comando('calcular');
exigir(($vazio['geral'] ?? '') === 'Marque ao menos uma linha.', 'calcular sem linha: ' . json_encode($vazio));
[, $sem] = $comando('calcular', array('chaves' => array('x')));
exigir(($sem['geral'] ?? '') === 'ERRO! Não foi encontrado produtos para processar! Informe suporte técnico', 'calcular sem produto: ' . json_encode($sem));

[, $calc, $b] = $comando('calcular', array('chaves' => array('70', '71')));
$passos = implode("\n", $b->passos);
exigir(str_contains((string) ($calc['geral'] ?? ''), '2 produto(s) marcado(s)') && str_contains((string) $calc['geral'], 'O saldo ainda não mudou') && substr_count($passos, "INSERT INTO D009A") === 2 && str_contains($passos, 'COMMIT'), 'calcula marcando o estoque: ' . json_encode($calc) . ' ' . $passos);

[, $calc, $b] = $comando('calcular', array('chaves' => array('70')), (new BancoFalso())->quando('fx_estoque_ext', array(array('D009A_Id' => '9'))));
exigir(str_contains(implode("\n", $b->passos), "UPDATE D009A SET D009A_Flag_Atualizar_Estoque = 'S' WHERE D009A_Id = 9"), 'calcula o que ja tem extensao: ' . implode("\n", $b->passos));

[, $marca, $b] = $comando('marcar', array('chaves' => array('70', '71'), 'campo' => 'cotar', 'valor' => 'S'));
$sql = implode("\n", $b->passos);
exigir(($marca['ok'] ?? false) === true && str_contains($sql, "D009_Flag_Cotar = 'S'") && str_contains($sql, 'D009_C007_Id_Comprar = 7') && str_contains($sql, 'D009_Id IN (70, 71)') && str_contains($sql, 'D009_C004_Id = 3'), 'marca cotar (EST009.php:18): ' . $sql);
[, $marca, $b] = $comando('marcar', array('chaves' => array('70'), 'campo' => 'comprar', 'valor' => 'N'));
exigir(str_contains(implode("\n", $b->passos), "D009_Flag_Comprar = 'N'"), 'desmarca comprar (EST009.php:34): ' . implode("\n", $b->passos));
[, $marca, $b] = $comando('marcar', array('chaves' => array('70'), 'campo' => 'nao', 'valor' => 'S'));
$sql = implode("\n", $b->passos);
exigir(str_contains($sql, "D049_Flag_Nao_Comprar = 'S'") && str_contains($sql, 'D009_Id IN (70)'), 'nao comprar no D049 do produto (EST009.php:50): ' . $sql);

$fornecedor = static fn (array $sobre = array()): array => array(array(
    'D024_Id' => '40', 'D024_Nome_Empresa' => 'ACO', 'D009_Ids' => '70', 'total' => '1', 'T218_Id' => '700',
) + $sobre);
[, $cot] = $comando('cotacao');
exigir(($cot['geral'] ?? '') === 'Nenhum produto foi selecionado', 'cotacao sem marcado: ' . json_encode($cot));
[, $cot] = $comando('cotacao', array(), (new BancoFalso())->quando('fx_cotar_estoque', array(array('D024_Id' => '0', 'total' => '1'))));
exigir(($cot['geral'] ?? '') === 'Existe um produto sem fornecedor.', 'um sem fornecedor: ' . json_encode($cot));
[, $cot] = $comando('cotacao', array(), (new BancoFalso())->quando('fx_cotar_estoque', array(array('D024_Id' => '', 'total' => '2'))));
exigir(($cot['geral'] ?? '') === 'Existem 2 produtos sem fornecedor.', 'varios sem fornecedor: ' . json_encode($cot));
[, $cot] = $comando('cotacao', array(), (new BancoFalso())->quando('fx_cotar_estoque', $fornecedor()));
exigir(str_contains((string) ($cot['confirmar'] ?? ''), 'Será gerada uma ordem de compra para o fornecedor:') && str_contains((string) $cot['confirmar'], 'ACO 1 produtos'), 'a pergunta da cotacao (grid_func-ajax.php:1086): ' . json_encode($cot));

$item = array(array(
    'D001_Codigo_Produto' => 'P1', 'D001_Descricao_Produto' => 'PARAFUSO', 'D009_Quantidade_Comprar' => '0',
    'D009_Quantidade_Comprar_Calculada' => '4', 'D009_Id' => '70', 'D041_Valor_Base' => '1.50', 'D009_C004_Id' => '3',
    'D005_Id' => '9', 'D037_Id' => '2', 'D083_Codigo_Produto_Fornecedor' => 'FOR-1',
));
[, $cot, $b] = $comando('cotacao', array('confirmado' => 'S'), (new BancoFalso())
    ->quando('fx_cotar_estoque', $fornecedor())
    ->quando('fx_cotar_grupo', array(array('proximo' => '8')))
    ->quando('fx_cotar_contato', array(array('T218_D013_Id' => '15')))
    ->quando('fx_cotar_itens', $item), array(94), array('C031' => array('comprasCalcularST' => 'S')));
$passos = implode("\n", $b->passos);
exigir(($cot['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T218') && str_contains($passos, "'40'") && str_contains($passos, "'6'") && str_contains($passos, "'8'") && str_contains($passos, "'15'") && str_contains($passos, "'S'") && str_contains($passos, 'INSERT INTO T218A') && str_contains($passos, 'INSERT INTO T219') && str_contains($passos, "'4'") && str_contains($passos, "'FOR-1'") && str_contains($passos, "D009_Flag_Cotar = 'N'") && str_contains($passos, 'COMMIT'), 'gera a cotacao (EST015.php:9406): ' . $passos);

// O item vem com a NCM e a unidade do produto (EST015.php:9447-9471).
$sql = $b->ultima('fx_cotar_itens');
exigir(str_contains($sql, 'LEFT JOIN D037 ON D037_Id = D001_D037_Id') && str_contains($sql, 'LEFT JOIN D005 ON D005_Id = D001_D005_Id'), 'os itens juntam a D037 e a D005: ' . $sql);
// A leitura que falha ou volta vazia nao pode gravar cotacao sem item.
$comLeitura = static fn (string $marca, array|false $resposta): array => $comando('cotacao', array('confirmado' => 'S'), (new BancoFalso())
    ->quando($marca, static fn (): array|false => $resposta)
    ->quando('fx_cotar_estoque', $fornecedor())
    ->quando('fx_cotar_grupo', array(array('proximo' => '8')))
    ->quando('fx_cotar_itens', $item));
foreach (array(array('fx_cotar_itens', false), array('fx_cotar_itens', array()), array('fx_cotar_grupo', false), array('fx_cotar_contato', false)) as [$marca, $resposta]) {
    [, $cot, $b] = $comLeitura($marca, $resposta);
    exigir(($cot['ok'] ?? true) === false && ($cot['geral'] ?? '') !== '' && end($b->passos) === 'ROLLBACK' && !in_array('COMMIT', $b->passos, true), 'cotacao com leitura ruim (' . $marca . ') desfaz: ' . json_encode($cot) . ' ' . implode("\n", $b->passos));
}
[, $cot] = $comLeitura('fx_cotar_estoque', false);
exigir(($cot['geral'] ?? '') === 'Não foi possível ler os produtos marcados.', 'a leitura que falha nao vira nenhum produto: ' . json_encode($cot));
// O calcular tambem: sem saber se a extensao existe, nao inclui outra.
[, $calc, $b] = $comando('calcular', array('chaves' => array('70')), (new BancoFalso())->quando('fx_estoque_ext', static fn (): false => false));
exigir(($calc['ok'] ?? true) === false && $b->passos === array('ROLLBACK'), 'calcular com leitura que falha: ' . implode("\n", $b->passos));

$marcadoOc = array(array('T006_Id' => '60', 'T219_Id' => '900', 'T218_Id' => '700', 'D024_Id' => '40', 'D024_Nome_Empresa' => 'ACO', 'T219_Quantidade' => '1', 'Falta' => '1'));
[, $oc] = $comando('ordem');
exigir(($oc['geral'] ?? '') === 'Nenhum produto foi selecionado', 'oc sem marcado: ' . json_encode($oc));
[, $oc] = $comando('ordem', array(), (new BancoFalso())->quando('fx_oc_itens', $marcadoOc));
exigir(str_contains((string) ($oc['confirmar'] ?? ''), 'ACO 1 produto(s)'), 'a pergunta da oc: ' . json_encode($oc));
[, $oc, $b] = $comando('ordem', array('confirmado' => 'S'), (new BancoFalso())
    ->quando('fx_oc_itens', $marcadoOc)
    ->quando('fx_verificar_oc', array(array('itens' => '1', 'ordens' => '1', 'compradores' => 'Ana'))));
$passos = implode("\n", $b->passos);
exigir(($oc['ok'] ?? false) === true && ($oc['abrir']['rota'] ?? '') === '/fx/est/ordens/' && str_contains($passos, 'INSERT INTO T224') && str_contains($passos, 'T218_Id = 700'), 'gera a oc pela cotacao: ' . json_encode($oc) . ' ' . $passos);

echo "ok\n";
