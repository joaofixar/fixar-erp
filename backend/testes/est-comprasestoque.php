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

// Só a quantidade a comprar se altera, na lista ou na janela da linha. A busca da barra
// procura no código, na referência e na descrição.
$banco = new BancoFalso();
[, $lista] = pedirJson('est', 'comprasestoque', '', 'pagina=1&fx_busca=abroc', permissoes: array(94), banco: $banco);
$editaveis = static fn (array $l): array => array_column(array_filter($l['colunas'], static fn (array $c): bool => (bool) ($c['editavel'] ?? false)), 'id');
exigir($editaveis($lista) === array('D009_Quantidade_Comprar') && $lista['incluir']['permitido'] === false, 'so a quantidade se altera: ' . json_encode($editaveis($lista)));
$celula = static fn (string $valor, array $achado): array => pedirJson('est', 'comprasestoque', 'celula', post: array('chave' => '9', 'campo' => 'D009_Quantidade_Comprar', 'valor' => $valor), envio: true, permissoes: array(94),
    banco: $GLOBALS['b'] = (new BancoFalso())->quando('fx_estoque_pertence', $achado));
exigir(($celula('7,00', array(array('D009_Id' => '9')))[1]['ok'] ?? null) === true && str_contains(implode(' ', $GLOBALS['b']->passos), "D009_Quantidade_Comprar"), 'a quantidade grava: ' . json_encode($GLOBALS['b']->passos));
exigir(($celula('-1,00', array(array('D009_Id' => '9')))[1]['ok'] ?? null) === false && $GLOBALS['b']->passos === array(), 'negativa nao grava');
exigir(($celula('7,00', array())[1]['ok'] ?? null) !== true && $GLOBALS['b']->passos === array(), 'de outra empresa nao grava');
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

// Calcular (est009/grid_func-ajax.php:469): o saldo pelo histórico, o custo, a reserva, a OC, a OP, os similares e as
// estatísticas, um produto por transação.
$linha = static fn (array $sobre): array => $sobre + array(
    'T001_Id' => '1', 'T001_Quantidade' => '0', 'T001_Flag_Operacao' => 'E', 'T001_Flag_Atualiza_Custo' => 'N', 'T001_Quantidade_Saldo' => '0',
    'T001_Valor_Custo_Unitario' => '0', 'T001_Valor_Custo_Medio_Unitario' => '0', 'T001_T066_Id' => '5', 'T001_Flag_MMF' => 'N',
    'T001_Data_Lancamento' => '2026-01-10', 'Preco' => '0', 'T001_Valor_ST_Unitario' => '0', 'Mes' => '20261', 'T001_Valor_Custo_Mes_Anterior' => '0',
    'T001_Valor_Custo_Medio_Mes_Anterior' => '0', 'T001_Quantidade_Saldo_Mes_Anterior' => '0', 'T001_Quantidado_Saldo_Locacao' => '0',
    'T001_Estoque_Locacao' => '', 'D004_Flag_Somar_Estoque_Fisico' => 'S',
);
$bancoCalcular = static fn (array $produtos = array('70')): BancoFalso => (new BancoFalso())
    ->quando('fx_calcular_produtos', array_map(static fn (string $id): array => array('D009_Id' => $id, 'D001_Codigo_Produto' => 'P' . $id), $produtos))
    ->quando('IFNULL(D009A_Id, 0)', array(array('D009_Id' => '70', 'D009A_Id' => '9')))
    ->quando('ORDER BY T001_Data_Lancamento, T001_Id', array(
        $linha(array('T001_Quantidade' => '10', 'T001_Flag_Atualiza_Custo' => 'S', 'T001_Valor_Custo_Unitario' => '2', 'Preco' => '2', 'T001_Valor_ST_Unitario' => '0.5')),
        $linha(array('T001_Id' => '2', 'T001_Quantidade' => '4', 'T001_Flag_Operacao' => 'S', 'T001_Flag_MMF' => 'S', 'T001_Data_Lancamento' => '2026-01-12')),
    ))
    ->quando('D009_Data_Atualizacao_Preco_Tabela', array(array('D009_Id' => '70', 'D009_Quantidade_Estoque' => '6', 'D049_Flag_Tipo' => 'RV')))
    ->quando('fx_recalculo_saldo', array(array('Saldo' => '6', 'D009_D049_Id' => '49', 'D049_D001_Id' => '11', 'OC' => '3', 'OP' => '0')))
    ->quando('fx_recalculo_similares', array(array('D009_Id' => '70', 'D009_Quantidade_Estoque' => '6'), array('D009_Id' => '80', 'D009_Quantidade_Estoque' => '9')))
    ->quando('fx_estatistica_produto', array(array(
        'D009_Quantidade_Estoque' => '6', 'D009_Quantidade_Estoque_Liquido' => '5', 'D009_Meses_MMF' => '6', 'D009_Meses_Compra' => '2', 'D009_Meses_Reposicao' => '1',
        'D049_Quantidade_Minima_Compra' => '0', 'D009_Quantidade_OC' => '3', 'D049_Quantidade_Embalagem_Compra' => '10', 'D009_Quantidade_Minima_Estoque' => '0',
    )))
    ->quando('fx_estatistica_consumo', array(array('Frequencia' => '3', 'Consumo' => '60', 'Clientes' => '2', 'Meses' => '2')))
    ->quando('fx_estatistica_orcado', array(array('Quantidade' => '12')))
    ->quando('fx_estatistica_compra', array(array('Data' => date('Y-m-d', strtotime('-2 months -3 days')))))
    ->quando('fx_estatistica_periodo', array(array('Quantidade' => '18')));
$opcoes = array('C031' => array('calculaEstoqueMinimoMaximoProduto' => 'S', 'estoqueSugestaoCompra' => 'F', 'tipoCusto' => 'E', 'custoPrincipal' => 'U'));
[, $calc, $b] = $comando('calcular', array('chaves' => array('70')), $bancoCalcular(), array(94), $opcoes);
$sql = implode("\n", $b->passos);
exigir(($calc['ok'] ?? false) === true && ($calc['geral'] ?? '') === '1 produto recalculado.', 'diz quantos recalculou: ' . json_encode($calc, JSON_UNESCAPED_UNICODE) . $sql);
exigir(str_contains($sql, "UPDATE D009 SET D009_Quantidade_Estoque = '6.000000'"), 'o saldo sai do historico: 10 - 4: ' . $sql);
exigir(str_contains($sql, "D009_Valor_Custo_ST_Unitario = '0.500000'"), 'o ST da ultima compra: ' . $sql);
// 60 em 6 meses = 10 por mês; mínimo 10 * (2 + 1) = 30; comprar 30 - 5 - 3 = 22, em caixas de 10: 30.
exigir(str_contains($sql, "D009_Quantidade_Minima_Estoque = '30.000000'") && str_contains($sql, "D009_Quantidade_Comprar_Calculada = '30.000000'") && str_contains($sql, "D009_Quantidade_Consumo = '60.000000'"), 'as estatisticas (CAD002.php:7564): ' . $sql);
// 6 em estoque / 10 por mês = 0,6; antes da compra 18 / 6 = 3; depois, 18 nos 2 meses que passaram = 9.
exigir(str_contains($sql, "D009A_Quantidade_Meses_Estoque = '0.600000'") && str_contains($sql, "D009A_Media_Venda_Antes_Ultima_Compra = '3.000000'") && str_contains($sql, "D009A_Media_Venda_Apos_Ultima_Compra = '9.000000'"), 'as medias da compra: ' . $sql);
exigir(str_contains($sql, "D009_Quantidade_Estoque_Similar = '9.000000' WHERE D009_Id = '70'") && str_contains($sql, "D009_Quantidade_Estoque_Similar = '6.000000' WHERE D009_Id = '80'"), 'os similares somam os outros: ' . $sql);
exigir(end($b->passos) === 'COMMIT' && !str_contains(json_encode($calc), 'Hardness'), 'grava tudo junto');
exigir(str_contains($b->ultima('fx_calcular_produtos'), "D009_C004_Id = '3'"), 'so produto da empresa: ' . $b->ultima('fx_calcular_produtos'));

// Produto de outra empresa: nada roda para ele.
[, $calc, $b] = $comando('calcular', array('chaves' => array('70', '99')), $bancoCalcular(), array(94), $opcoes);
exigir(($calc['ok'] ?? false) === true && str_contains((string) $calc['geral'], '1 produto recalculado') && str_contains((string) $calc['geral'], '1 não encontrado') && !str_contains(implode("\n", $b->passos), "'99'"), 'o de fora fica de fora: ' . json_encode($calc, JSON_UNESCAPED_UNICODE));
[, $calc, $b] = $comando('calcular', array('chaves' => array('99')), $bancoCalcular(array()));
exigir(($calc['ok'] ?? true) === false && $b->passos === array(), 'so produto de fora: ' . json_encode($calc));

// O item em aberto: a locação de mais estoque fora da LOJA, e a OC de 3 que o primeiro item consome.
$abertos = array(
    array('T006_Id' => '61', 'T006_T005_Id' => '9', 'T006_Quantidade' => '2', 'T006_Quantidade_Estoque' => '0', 'Gravado' => '0', 'T006_T066_Id' => '1', 'T004A_T066_Id' => null),
    array('T006_Id' => '62', 'T006_T005_Id' => '10', 'T006_Quantidade' => '8', 'T006_Quantidade_Estoque' => '0', 'Gravado' => '1.00000', 'T006_T066_Id' => '6', 'T004A_T066_Id' => null),
);
$falso = $bancoCalcular()->quando('T006_T006_Id_Dividir = ', array())->quando('fx_recalculo_fila', $abertos)->quando('fx_recalculo_locacao', $abertos)
    ->quando('fx_recalculo_pedidos', array(array('T005_Id' => '9'), array('T005_Id' => '10')))
    ->quando('AS Liquido', array(array('T066_Id' => '5', 'D004_Local' => 'LOJA', 'Liquido' => '50'), array('T066_Id' => '6', 'D004_Local' => 'A1', 'Liquido' => '20'), array('T066_Id' => '7', 'D004_Local' => 'B2', 'Liquido' => '2')));
[, $calc, $b] = $comando('calcular', array('chaves' => array('70')), $falso, array(94), $opcoes);
$sql = implode("\n", $b->passos);
exigir(($calc['ok'] ?? false) === true && str_contains($sql, "T006_T066_Id = '7' WHERE T006_Id = '61'") && !str_contains($sql, "WHERE T006_Id = '62'\nUPDATE T066"), 'a locacao com o liquido igual ao item, e a que ja estava certa fica: ' . $sql);
exigir(str_contains($sql, "T006_Quantidade_OC = '3.000000' WHERE T006_Id = '61'") && !str_contains($sql, "T006_Quantidade_OC = '1.000000'") && str_contains($sql, "T006_Quantidade_OP = '0.000000' WHERE T006_Id = '62'"), 'a OC vai na ordem e so grava o que mudou: ' . $sql);
exigir(str_contains($sql, "T005_Gravar_Totalizacao_4('9')") && !str_contains($sql, "T005_Gravar_Totalizacao_4('10')"), 'totaliza so o pedido que mudou: ' . $sql);
exigir(str_contains($b->ultima('FROM T005 WHERE T005_Id IN'), "'9', '10') ORDER BY T005_Id FOR UPDATE"), 'trava os pedidos em aberto');

// Uma falha em qualquer passo desfaz aquele produto inteiro e diz qual foi; o anterior fica.
foreach (array('UPDATE T001', 'UPDATE T066', 'D009_Data_Reprocessa_Historico', 'D009_Quantidade_Estoque_Similar', 'D009_Quantidade_Comprar_Calculada', 'D009A_Quantidade_Orcada') as $passo) {
    $falso = $bancoCalcular();
    $falso->recusar = array($passo);
    [, $calc, $b] = $comando('calcular', array('chaves' => array('70')), $falso, array(94), $opcoes);
    exigir(($calc['ok'] ?? true) === false && str_contains((string) $calc['geral'], 'P70') && end($b->passos) === 'ROLLBACK' && !in_array('COMMIT', $b->passos, true), 'falha em ' . $passo . ': ' . json_encode($calc, JSON_UNESCAPED_UNICODE));
}
foreach (array('fx_recalculo_saldo', 'fx_recalculo_locacao', 'fx_recalculo_fila', 'fx_recalculo_similares', 'fx_estatistica_produto', 'fx_estatistica_consumo') as $marca) {
    [, $calc, $b] = $comando('calcular', array('chaves' => array('70')), (new BancoFalso())->quando($marca, static fn (): false => false)
        ->quando('fx_calcular_produtos', array(array('D009_Id' => '70', 'D001_Codigo_Produto' => 'P70')))
        ->quando('IFNULL(D009A_Id, 0)', array(array('D009_Id' => '70', 'D009A_Id' => '9')))
        ->quando('D009_Data_Atualizacao_Preco_Tabela', array(array('D009_Id' => '70')))
        ->quando('fx_recalculo_saldo', array(array('Saldo' => '6', 'D009_D049_Id' => '49', 'D049_D001_Id' => '11', 'OC' => '3', 'OP' => '0')))
        ->quando('fx_estatistica_produto', array(array('D009_Meses_MMF' => '6'))), array(94), $opcoes);
    exigir(($calc['ok'] ?? true) === false && end($b->passos) === 'ROLLBACK', 'leitura que falha em ' . $marca . ': ' . json_encode($calc) . end($b->passos));
}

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
