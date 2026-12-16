<?php

// IPV, descontos e parcelas da ordem de compra, ticket 34: comandos da ficha de est/ordens
// e a lista est/ordemparcelas. O T224_Valor_Total do exemplo é R$ 87,00, já com 80 de produtos,
// 10 de serviços, 5 de agregados e menos 8 de trocas (T224_Gravar_Totalizacao_3.sql:118-129).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$base = array('T224_Valor_Total' => '87', 'total' => '87');
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T224_Id FROM T224 WHERE T224_Id = 500 AND T224_C004_Id = 3', array(array('T224_Id' => '500')))
    ->quando('WHERE T224_Id = 7 AND', array())
    ->quando('fx_base_parcelas', array($base))
    ->quando('SELECT T224_Valor_Total FROM T224 WHERE', array(array('T224_Valor_Total' => '200')))
    ->quando('T225_Valor_Custo_Unitario FROM T225', array(array('T225_Id' => '81', 'T225_Valor_Custo_Unitario' => '10'), array('T225_Id' => '82', 'T225_Valor_Custo_Unitario' => '4')))
    ->quando('T225_Percentual_Desconto_Bruto FROM T225', array(array('T225_Id' => '81', 'T225_Percentual_Desconto' => '0', 'T225_Percentual_Desconto_Bruto' => '0'), array('T225_Id' => '82', 'T225_Percentual_Desconto' => '0', 'T225_Percentual_Desconto_Bruto' => '0')))
    ->quando('FROM C004', array(array('C004_Tipo_Juros' => 'S', 'C004_Taxa_Juros' => '2', 'C004_Parcelas_Isentas_Juros' => '3')))
    ->quando('FROM T226 WHERE T226_T224_Id', array())
    ->quando('FROM D031', array(array('D031_Id' => '4', 'D031_Portador' => 'BOLETO')));
$comando = static fn (string $nome, array $post, ?BancoFalso $b = null, array $permissoes = array(171)): array => pedirJson('est', 'ordens', 'comando/' . $nome, post: $post + array('chave' => '500'), envio: true, permissoes: $permissoes, banco: $b ?? $banco());

// A ficha traz os cinco comandos; o rótulo de cada número soma produtos, serviços, agregados e tira as trocas.
[$status, $ficha] = pedirJson('est', 'ordens', 'form', 'acaoId=500', permissoes: array(171), banco: $banco());
$comandos = array_column($ficha['comandos'] ?? array(), null, 'nome');
exigir($status === 200 && isset($comandos['ipv'], $comandos['desconto'], $comandos['descontoReais'], $comandos['valorTotal'], $comandos['parcelas']), 'os comandos da ficha: ' . json_encode(array_keys($comandos)));
$simulacao = array_column(array_column($comandos['parcelas']['campos'], null, 'id')['parcelas']['opcoes'], 'rotulo', 'valor');
exigir($simulacao['0'] === 'A COMBINAR' && $simulacao['3'] === '03 x - 29,00 = 87,00' && $simulacao['4'] === '04 x - 23,49* = 93,96' && count($simulacao) === 25, 'a simulacao (total 87, juros simples 2% depois de 3): ' . json_encode($simulacao));
exigir(!isset(array_column($comandos['parcelas']['campos'], null, 'id')['frete']), 'frete na primeira parcela so com a C031');

[$status] = $comando('ipv', array('ipv' => '1,5'), null, array());
exigir($status === 403, 'ipv sem a C029: ' . $status);
[, $resposta] = $comando('ipv', array('chave' => '7', 'ipv' => '1,5'));
exigir(($resposta['ok'] ?? true) === false, 'ordem de fora: ' . json_encode($resposta));

// IPV 1,5: preço = custo x 1,5, com 2 casas (EST016.php:1182-1188).
[, $resposta, $b] = $comando('ipv', array('ipv' => '1,5'));
exigir(($resposta['ok'] ?? false) === true, 'aplica o ipv: ' . json_encode($resposta));
exigir(str_contains($b->passos[0] ?? '', "T225_Valor_Preco_Sem_Desconto_Unitario = '15.00'") && str_ends_with($b->passos[0], 'WHERE T225_Id = 81') && in_array("CALL T225_Gravar_Totalizacao('82')", $b->passos, true) && in_array("CALL T224_Gravar_Totalizacao_3('500')", $b->passos, true), 'passos do ipv: ' . json_encode($b->passos));
[, $resposta] = $comando('ipv', array('ipv' => '0'));
exigir(isset($resposta['erros']['ipv']), 'ipv zero: ' . json_encode($resposta));
[, $resposta] = $comando('ipv', array('ipv' => '2'), $banco(array('T225_Valor_Custo_Unitario FROM T225' => array())));
exigir(($resposta['geral'] ?? '') === 'Não existem itens para aplicar o IPV', 'sem itens: ' . json_encode($resposta));
[, $resposta] = $comando('ipv', array('ipv' => '2'), $banco(array('T224_Flag_Devolucao' => array(array('T224_Flag_Devolucao' => 'S', 'T224_Flag_Travar_Pedido' => '0')))));
exigir(($resposta['geral'] ?? '') === 'ISTO É UMA DEVOLUÇÃO', 'devolucao: ' . json_encode($resposta));

// Desconto de 10% sobre o preço de tabela (EST016.php:3986-3989) e sobre o preço do pedido (4008-4012).
[, $resposta, $b] = $comando('desconto', array('desconto' => '10,00000', 'base' => 'tabela'));
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0], "T225_Valor_Preco_Sem_Desconto_Unitario = T225_Valor_Preco_Original - (T225_Valor_Preco_Original * ('10' / 100))"), 'desconto de tabela: ' . json_encode($b->passos));
[, , $b] = $comando('desconto', array('desconto' => '10', 'base' => 'pedido'));
exigir(str_contains($b->passos[0], "T225_Valor_Preco_Sem_Desconto_Unitario = T225_Valor_Preco_Sem_Desconto_Unitario - (T225_Valor_Preco_Sem_Desconto_Unitario * ('10' / 100))"), 'desconto do pedido: ' . $b->passos[0]);

// R$ 20,00 de desconto num total de R$ 200,00 = 10%; definir o total em R$ 150,00 = 25%.
[, $resposta, $b] = $comando('descontoReais', array('valor' => '20,00'));
$depois = implode("\n", array_slice($b->passos, (int) array_search("CALL T224_Gravar_Totalizacao_3('500')", $b->passos, true)));
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0], "T225_Percentual_Desconto = '0',") && str_contains($depois, "T225_Percentual_Desconto = '10',"), 'desconto em reais: ' . json_encode($b->passos));
[, , $b] = $comando('valorTotal', array('valor' => '150,00'));
exigir(str_contains(implode("\n", $b->passos), "T225_Percentual_Desconto = '25',"), 'definir total: ' . json_encode($b->passos));

// Gerar 3 parcelas de R$ 87,00 a 30 dias, de 30 em 30: isentas de juros.
$gerar = array('parcelas' => '3', 'primeiroTipo' => 'Dias', 'primeiro' => '30', 'diasTipo' => 'I', 'dias' => '30', 'portador' => '4');
[, $resposta, $b] = $comando('parcelas', $gerar);
exigir(($resposta['ok'] ?? false) === true, 'gera as parcelas: ' . json_encode($resposta));
$inserts = array_values(array_filter($b->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T226')));
$em30 = date('Y-m-d', strtotime('+30 day'));
exigir(count($inserts) === 3
    && str_ends_with($inserts[0], "VALUES (500, 4, 1, 30, '" . $em30 . "', '0.00000', '0.00000', '29.00000')")
    && str_ends_with($inserts[1], "VALUES (500, 4, 2, 60, DATE_ADD(CURRENT_DATE(), INTERVAL 60 DAY), '0.00000', '0.00000', '29.00000')")
    && str_ends_with($inserts[2], "VALUES (500, 4, 3, 90, DATE_ADD(CURRENT_DATE(), INTERVAL 90 DAY), '0.00000', '0.00000', '29.00000')"), 'as parcelas: ' . json_encode($inserts));
exigir($b->passos[0] === 'DELETE FROM T226 WHERE T226_T224_Id = 500' && str_contains(implode("\n", $b->passos), "T224_Pgto_Parcelas = 3, T224_Pgto_Primeiro_Vcto_Tipo = 'Dias'"), 'refaz e guarda a escolha: ' . json_encode($b->passos));

// 4 parcelas passam das isentas: juros simples de 2% (87 x 1,08 / 4 = 23,49).
[, , $b] = $comando('parcelas', array('parcelas' => '4') + $gerar);
$inserts = array_values(array_filter($b->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T226')));
exigir(count($inserts) === 4 && str_ends_with($inserts[3], "'2.00000', '1.74000', '23.49000')"), 'parcelas com juros: ' . json_encode($inserts));

[, $resposta] = $comando('parcelas', array('diasTipo' => 'F', 'dias' => '32') + $gerar);
exigir(($resposta['erros']['dias'] ?? '') === 'Por favor, insira um dia válido', 'dia fixo invalido: ' . json_encode($resposta));

[, $resposta, $b] = $comando('parcelas', array('parcelas' => '0'));
exigir(($resposta['ok'] ?? false) === true && $b->passos[0] === 'DELETE FROM T226 WHERE T226_T224_Id = 500' && count(array_filter($b->passos, static fn (string $s): bool => str_starts_with($s, 'INSERT'))) === 0, 'a combinar: ' . json_encode($b->passos));

[$status, , $b] = pedirJson('est', 'ordens', 'filha/parcelas/500', permissoes: array(171), banco: $banco());
exigir($status === 200 && str_contains($b->ultima('LIMIT'), 'T226_T224_Id') && str_contains($b->ultima('LIMIT'), 'T224_C004_Id = 3'), 'a lista de parcelas: ' . $status . ' ' . $b->ultima('LIMIT'));

echo "ok\n";
