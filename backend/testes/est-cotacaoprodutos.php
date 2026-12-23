<?php

// Os produtos da cotação (est/cotacaoprodutos), lista filha da ficha de est/cotacoes, ticket 17 parte 2:
// est015GridProdutos, est015FormProdutos e est015FormProdutosEditar (src/hardness3/prog/est/est015)
// e os gatilhos da configuracoes/T219.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Cotacaoprodutos\Itens;
use Fx\Prog\Est\Cotacaoprodutos\Regras;

// A cotação 700 é da empresa 3; o item 81 é dela. O fornecedor 55 é da UF da empresa (D018 10).
$doItem = array('T219_Id' => '81', 'T219_T218_Id' => '700', 'T219_D009_Id' => '900', 'T219_D006_Id' => '', 'T219_Flag_Origem_Produto' => '0',
    'T219_Flag_Destino_Produto' => '2', 'T218_Id' => '700', 'T218_D024_Id' => '55', 'T218_C004_Id' => '3', 'T218_Flag_Acp' => '6',
    'T218_Flag_Calcular_IPI' => 'S', 'T218_Flag_Calcular_ICMS' => 'S', 'T218_Flag_Calcular_ST' => 'S', 'D018_UF' => 'SP',
    'D053_Aliquota_ICMS_Compra' => '12', 'D001_D037_Id' => '1', 'D001_Codigo_Produto' => 'P10', 'D001_Peso_Unitario_Kg' => '0.5');
// Duas regras de compra (D145): a de fora do estado tem mais condições, mas não vale.
$regrasDeCompra = array(
    array('D145_Id' => '1', 'D145_D006_Id' => '1102', 'qtdeRegras' => '1', 'D145_Dentro_Fora_Estado' => 'D'),
    array('D145_Id' => '2', 'D145_D006_Id' => '2102', 'qtdeRegras' => '3', 'D145_Dentro_Fora_Estado' => 'F'),
);
// $antes: respostas que valem antes das de base (o BancoFalso fica com a primeira que casa).
$cotacao = static fn (array $item = array(), array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT * FROM T219 WHERE T219_Id IN', array(array('T219_Id' => '81', 'T219_T218_Id' => '700')))
    ->quando('AND T218_C004_Id = 3', static fn (string $sql): array => str_contains($sql, 'FROM T219') ? array($item + $doItem) : array(array('T218_Id' => '700', 'T218_D024_Id' => '55', 'T218_Flag_Destino_Produto' => '2')))
    ->quando('SELECT T219_D006_Id, T219_D009_Id', array($item + $doItem))
    ->quando('FROM D145', $regrasDeCompra)
    ->quando('WHERE D024_Id=55', array(array('D018_Id' => '10', 'C004_D018_Id' => '10', 'D024_Flag_Contribuinte' => '1', 'D024_D006_Id' => '0')))
    ->quando('FROM D006 LEFT JOIN D059', array(array('D006_Id' => '1102', 'D059_Id' => '1', 'D059_Codigo_ST' => '00', 'D088_Codigo_ST' => '50', 'D006_Flag_Substituicao_Tributaria' => 'N')))
    ->quando('D009_IPI_compra', array(array('D005_Id' => '20', 'D005_Classificacao_Fiscal' => '73181500', 'Aliquota_IPI' => '5', 'Percentual_Reducao_IPI' => '0',
        'D149_Regras_MVA_Compra' => 'ICM SP 7', 'D149_Aliquota_PIS' => '1.65', 'D049_Origem_Mercadoria' => '0', 'D009_Origem_Mercadoria' => '')))
    ->quando('SELECT T219_T218_Id FROM T219', array(array('T219_T218_Id' => '700')))
    ->quando('FROM D009', array(array('D001_Codigo_Produto' => 'P10', 'D001_Descricao_Produto' => 'PARAFUSO', 'D082_Marca' => 'FIXAR', 'D001_D037_Id' => '1', 'D001_D005_Id' => '20', 'D083_Codigo_Produto_Fornecedor' => 'F-10', 'D049_Origem_Mercadoria' => '0', 'D005_Flag_Ativo' => 'S', 'D009_Quantidade_Estoque_Liquido' => '5', 'D009_Quantidade_Estoque_Loja' => '2', 'D009_Quantidade_OC' => '0', 'D009_Quantidade_Estoque_Fora' => '1')))
    ->quando('FROM D069', array())
    ->quando('ORDER BY T218_Id DESC LIMIT 1', array());

// A ficha da cotação leva os produtos ao lado.
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $cotacao());
exigir($status === 200 && ($ficha['filhas'][0]['rota'] ?? '') === '/fx/est/cotacoes/filha/produtos/700/' && ($ficha['filhas'][0]['edicao'] ?? '') === 'aoLado', 'a ficha leva os produtos: ' . json_encode($ficha['filhas'] ?? $ficha));

// A lista: os itens da cotação, na ordem do item (grid.php:383).
[$status, $lista, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700', permissoes: array(170), banco: $cotacao());
exigir($status === 200, 'a lista abre: ' . $status . ' ' . json_encode($lista));
exigir(array_slice(array_column($lista['colunas'], 'rotulo'), 0, 8) === array('It', 'Código', 'Sub-item', 'Cód.Forn', 'Produto', 'Marca', 'TP', 'CFOP'), 'as colunas do est015GridProdutos: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T219_T218_Id') && str_contains($sql, "'700'") && str_contains($sql, 'T218_C004_Id = 3') && str_contains($sql, 'ORDER BY T219_Item, T219_Id'), 'da cotacao e da empresa: ' . $sql);
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array(Fx\Prog\Est\Cotacaoprodutos\Tela::RECALCULAR, Fx\Prog\Est\Cotacaoprodutos\Tela::DIVIDIR, Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR), 'recalcular, dividir e excluir marcados: ' . json_encode($lista['comandos'] ?? null));
[$status] = pedirJson('est', 'cotacoes', 'filha/produtos/700', permissoes: array(), banco: $cotacao());
exigir($status === 403, 'sem a C029 170: ' . $status);

// Escolher o produto preenche o item (est015CampoProcuraProduto.js:11-44).
[, $calculo, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form/calcular', post: array('campo' => 'T219_D009_Id', 'T219_D009_Id' => '900'), envio: true, permissoes: array(170), banco: $cotacao());
$v = $calculo['valores'] ?? array();
exigir(($v['T219_D006_Id'] ?? '') === '1102', 'o CFOP da regra de compra que vale (form_func-ajax.php:239): ' . json_encode($v));
exigir(($v['T219_Descricao_Produto'] ?? '') === 'PARAFUSO' && ($v['T219_D005_Id'] ?? '') === '20' && ($v['T219_Codigo_Substituto'] ?? '') === 'F-10' && ($v['T219_Flag_Destino_Produto'] ?? '') === '2' && ($v['fx_estoqueTotal'] ?? '') === '7,00', 'o produto preenche o item: ' . json_encode($calculo));
exigir(str_contains($banco->ultima('FROM D009'), 'D083_D024_Id=55') && str_contains($banco->ultima('FROM D009'), 'D009_C004_Id = 3'), 'o codigo do fornecedor da cotacao e o produto da empresa: ' . $banco->ultima('FROM D009'));

// Incluir (form.php:919-993 e o insertAfter, T219.php:46-66).
$item = array('T219_D009_Id' => '900', 'T219_Descricao_Produto' => 'PARAFUSO', 'T219_Quantidade' => '10,000', 'T219_D037_Id' => '1', 'T219_Valor_Preco_Unitario' => '2,5000', 'T219_D005_Id' => '20');
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form', post: $item, envio: true, permissoes: array(170), banco: $cotacao());
exigir(($resposta['ok'] ?? false) === true, 'inclui: ' . json_encode($resposta));
exigir(str_starts_with($banco->passos[0] ?? '', 'INSERT INTO T219 ') && str_contains($banco->passos[0], "'700'"), 'grava na cotacao da rota: ' . ($banco->passos[0] ?? ''));
$passos = implode("\n", $banco->passos);
foreach (array('UPDATE T219 SET T219_D006_Id = 1102 WHERE T219_Id = 1', 'T219_Aliquota_ICMS = 7', 'T219_Aliquota_IPI = 5', 'T219_Aliquota_PIS = 1.65',
    "T219_Flag_Situacao_Tributaria = '000'", "T219_Classificacao_Fiscal = '73181500'", "T219_Situacao_Tributaria_IPI = 50,", "T219_Flag_ST = 'N'",
    'INSERT INTO T219A (T219A_T219_Id', 'ON DUPLICATE KEY UPDATE T219A_Percentual_Reducao_ICMS_IE_ST', 'INSERT INTO T218A (T218A_T218_Id) SELECT 700',
    'T219_C004_Id = 3, T219_Item = 9999, T219_Codigo_Produto = D001_Codigo_Produto', 'T219_Valor_Preco_Original = T219_Valor_Preco_Unitario', "CALL T219_Gravar_Totalizacao('1')", 'SET T218_D006_Id = T219_D006_Id', "CALL T218_Gravar_Totalizacao_3('700')", 'UPDATE T219 SET T219_Item = (@fx_item := @fx_item + 1) WHERE T219_T218_Id = 700', 'INSERT INTO D085') as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de incluir sem ' . $trecho . ': ' . $passos);
}
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form', post: $item, envio: true, permissoes: array(170), banco: $cotacao(array(), array(
    'SELECT T219_D006_Id, T219_D009_Id' => static fn (): bool => false,
)));
exigir(($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') !== '' && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'leitura recusada depois de incluir desfaz: ' . json_encode(array($resposta, $banco->passos)));
[, $resposta] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form', post: array('T219_Quantidade' => '0') + $item, envio: true, permissoes: array(170), banco: $cotacao());
exigir(isset($resposta['erros']['T219_Quantidade']), 'quantidade maior que zero (T219.php:27): ' . json_encode($resposta));

// Alterar (T219.php:74-102): totaliza, homologa e grava o código no fornecedor.
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form', 'acaoId=81', $item, true, array(170), $cotacao());
exigir(($resposta['ok'] ?? false) === true, 'altera: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array("CALL T219_Gravar_Totalizacao('81')", "SET T241_Flag_Homologado = 'S'", 'INSERT INTO T241', "D083_Flag_Cliente = 'S'", 'INSERT INTO D083') as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de alterar sem ' . $trecho . ': ' . $passos);
}
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form', 'acaoId=81', $item, true, array(170), $cotacao(array('T219_T006_Id' => '5')));
exigir(($resposta['geral'] ?? '') === Regras::LIGADO_A_VENDA && $banco->passos === array(), 'item de pedido de venda segue no Hardness: ' . json_encode($resposta));

// Excluir os marcados (form_func-ajax.php:1219-1230).
$marcados = static fn (array $emOc = array()): BancoFalso => $cotacao(antes: array(
    'SELECT * FROM T219 WHERE T219_Id IN' => array(array('T219_Id' => '81', 'T219_T218_Id' => '700'), array('T219_Id' => '82', 'T219_T218_Id' => '700')),
    'FROM T225' => $emOc,
));
[, $resposta] = pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/' . Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR, post: array('chaves' => array('81', '82')), envio: true, permissoes: array(170), banco: $marcados());
exigir(isset($resposta['confirmar']), 'pede confirmacao: ' . json_encode($resposta));
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/' . Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR, post: array('chaves' => array('81', '82'), 'confirmado' => 'S'), envio: true, permissoes: array(170), banco: $marcados());
exigir(($resposta['ok'] ?? false) === true, 'exclui: ' . json_encode($resposta));
exigir(in_array('DELETE FROM T219 WHERE T219_Id IN (81, 82)', $banco->passos, true) && in_array("CALL T218_Gravar_Totalizacao_3('700')", $banco->passos, true), 'apaga e totaliza: ' . json_encode($banco->passos));
exigir(count(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T162'))) === 2, 'uma T162 por item');
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/' . Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR, post: array('chaves' => array('81', '82'), 'confirmado' => 'S'), envio: true, permissoes: array(170), banco: $marcados(array(array('1' => '1'))));
exigir(($resposta['geral'] ?? '') === Itens::COM_OC && $banco->passos === array(), 'item em OC nao sai: ' . json_encode($resposta));

// Atualizar CFOP e alíquotas dos marcados (atualizarCFOP e atualizarAliquota, form_func-ajax.php:366-520 e 1232-1248).
$recalcular = static fn (BancoFalso $banco): array => pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/' . Fx\Prog\Est\Cotacaoprodutos\Tela::RECALCULAR, post: array('chaves' => array('81')), envio: true, permissoes: array(170), banco: $banco);
[, $resposta, $banco] = $recalcular($cotacao(array('T219_D006_Id' => '2102'), array('JOIN T225' => array())));
exigir(($resposta['ok'] ?? false) === true, 'recalcula: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array('SET T219_D006_Id = 1102, T219_Flag_Pre_Cadastro', 'T219_Aliquota_ICMS = 7', "CALL T219_Gravar_Totalizacao('81')", "CALL T218_Gravar_Totalizacao_3('700')") as $trecho) {
    exigir(str_contains($passos, $trecho), 'recalcular sem ' . $trecho . ': ' . $passos);
}
exigir(count(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T162'))) === 1, 'T162 do item recalculado');
[, $resposta, $banco] = $recalcular($cotacao(antes: array('JOIN T225' => array(array('1' => '1')))));
exigir(($resposta['geral'] ?? '') === Itens::FATURADA && $banco->passos === array(), 'cotacao com item em OC nao recalcula: ' . json_encode($resposta));
[, $resposta, $banco] = $recalcular($cotacao(antes: array('JOIN T225' => array(), 'D009_IPI_compra' => array())));
exigir(str_contains($resposta['geral'] ?? '', 'dados fiscais para o produto P10') && $banco->passos === array(), 'produto sem dados fiscais desfaz: ' . json_encode($resposta));

// A regra de CFOP (EST015::retornaCFOP): sem regra que valha, o CFOP do fornecedor.
$semRegra = $cotacao(antes: array('FROM D145' => array(array('D145_Id' => '2', 'D145_D006_Id' => '2102', 'qtdeRegras' => '3', 'D145_Dentro_Fora_Estado' => 'F'))));
$contexto = new Fx\Framework\Contexto(empresa: 3, usuario: 1, banco: $semRegra);
exigir(Fx\Prog\Est\Cotacaoprodutos\Cfop::doItem($contexto, '55', '900', '', '') === '', 'sem regra nem CFOP do fornecedor');
$doFornecedor = $cotacao(antes: array('FROM D145' => array(), 'WHERE D024_Id=55' => array(array('D024_D006_Id' => '1403'))));
exigir(Fx\Prog\Est\Cotacaoprodutos\Cfop::doItem(new Fx\Framework\Contexto(empresa: 3, usuario: 1, banco: $doFornecedor), '55', '900', '', '') === '1403', 'o CFOP do fornecedor');

// A lupa de produto: só os da empresa.
[$status, $lista, $banco] = pedirJson('est', 'produtosdacompra', '', 'pagina=1', permissoes: array(170), banco: new BancoFalso());
exigir($status === 200 && str_contains($banco->ultima('LIMIT'), 'D009_C004_Id = 3') && str_contains($banco->ultima('LIMIT'), 'GROUP BY D009_Id'), 'a lupa da empresa: ' . $banco->ultima('LIMIT'));

echo "ok\n";
