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

// A cotação 700 é da empresa 3; o item 81 é dela.
$cotacao = static fn (array $item = array()): BancoFalso => (new BancoFalso(array(array('existe' => '1'))))
    ->quando('AND T218_C004_Id = 3', static fn (string $sql): array => str_contains($sql, 'FROM T219') ? array(array('T219_Id' => '81', 'T219_T218_Id' => '700') + $item) : array(array('T218_Id' => '700', 'T218_D024_Id' => '55', 'T218_Flag_Destino_Produto' => '2')))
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
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array(Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR), 'excluir marcados: ' . json_encode($lista['comandos'] ?? null));
[$status] = pedirJson('est', 'cotacoes', 'filha/produtos/700', permissoes: array(), banco: $cotacao());
exigir($status === 403, 'sem a C029 170: ' . $status);

// Escolher o produto preenche o item (est015CampoProcuraProduto.js:11-44).
[, $calculo, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form/calcular', post: array('campo' => 'T219_D009_Id', 'T219_D009_Id' => '900'), envio: true, permissoes: array(170), banco: $cotacao());
$v = $calculo['valores'] ?? array();
exigir(($v['T219_Descricao_Produto'] ?? '') === 'PARAFUSO' && ($v['T219_D005_Id'] ?? '') === '20' && ($v['T219_Codigo_Substituto'] ?? '') === 'F-10' && ($v['T219_Flag_Destino_Produto'] ?? '') === '2' && ($v['fx_estoqueTotal'] ?? '') === '7,00', 'o produto preenche o item: ' . json_encode($calculo));
exigir(str_contains($banco->ultima('FROM D009'), 'D083_D024_Id=55') && str_contains($banco->ultima('FROM D009'), 'D009_C004_Id = 3'), 'o codigo do fornecedor da cotacao e o produto da empresa: ' . $banco->ultima('FROM D009'));

// Incluir (form.php:919-993 e o insertAfter, T219.php:46-66).
$item = array('T219_D009_Id' => '900', 'T219_Descricao_Produto' => 'PARAFUSO', 'T219_Quantidade' => '10,000', 'T219_D037_Id' => '1', 'T219_Valor_Preco_Unitario' => '2,5000', 'T219_D005_Id' => '20');
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/form', post: $item, envio: true, permissoes: array(170), banco: $cotacao());
exigir(($resposta['ok'] ?? false) === true, 'inclui: ' . json_encode($resposta));
exigir(str_starts_with($banco->passos[0] ?? '', 'INSERT INTO T219 ') && str_contains($banco->passos[0], "'700'"), 'grava na cotacao da rota: ' . ($banco->passos[0] ?? ''));
$passos = implode("\n", $banco->passos);
foreach (array('T219_C004_Id = 3, T219_Item = 9999, T219_Codigo_Produto = D001_Codigo_Produto', 'T219_Valor_Preco_Original = T219_Valor_Preco_Unitario', "CALL T219_Gravar_Totalizacao('1')", 'SET T218_D006_Id = T219_D006_Id', "CALL T218_Gravar_Totalizacao_3('700')", 'UPDATE T219 SET T219_Item = (@fx_item := @fx_item + 1) WHERE T219_T218_Id = 700', 'INSERT INTO D085') as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de incluir sem ' . $trecho . ': ' . $passos);
}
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
$marcados = static fn (array $emOc = array()): BancoFalso => $cotacao()
    ->quando('SELECT * FROM T219 WHERE T219_Id IN', array(array('T219_Id' => '81', 'T219_T218_Id' => '700'), array('T219_Id' => '82', 'T219_T218_Id' => '700')))
    ->quando('FROM T225', $emOc);
[, $resposta] = pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/' . Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR, post: array('chaves' => array('81', '82')), envio: true, permissoes: array(170), banco: $marcados());
exigir(isset($resposta['confirmar']), 'pede confirmacao: ' . json_encode($resposta));
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/' . Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR, post: array('chaves' => array('81', '82'), 'confirmado' => 'S'), envio: true, permissoes: array(170), banco: $marcados());
exigir(($resposta['ok'] ?? false) === true, 'exclui: ' . json_encode($resposta));
exigir(in_array('DELETE FROM T219 WHERE T219_Id IN (81, 82)', $banco->passos, true) && in_array("CALL T218_Gravar_Totalizacao_3('700')", $banco->passos, true), 'apaga e totaliza: ' . json_encode($banco->passos));
exigir(count(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T162'))) === 2, 'uma T162 por item');
[, $resposta, $banco] = pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/' . Fx\Prog\Est\Cotacaoprodutos\Tela::EXCLUIR, post: array('chaves' => array('81', '82'), 'confirmado' => 'S'), envio: true, permissoes: array(170), banco: $marcados(array(array('1' => '1'))));
exigir(($resposta['geral'] ?? '') === Itens::COM_OC && $banco->passos === array(), 'item em OC nao sai: ' . json_encode($resposta));

// A lupa de produto: só os da empresa.
[$status, $lista, $banco] = pedirJson('est', 'produtosdacompra', '', 'pagina=1', permissoes: array(170), banco: new BancoFalso());
exigir($status === 200 && str_contains($banco->ultima('LIMIT'), 'D009_C004_Id = 3') && str_contains($banco->ultima('LIMIT'), 'GROUP BY D009_Id'), 'a lupa da empresa: ' . $banco->ultima('LIMIT'));

echo "ok\n";
