<?php

// IPV, descontos e parcelas da cotação, ticket 18: comandos da ficha de est/cotacoes e a lista
// est/cotacaoparcelas.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// A cotação 700 é da empresa 3, com os itens 81 e 82 e total de R$ 100,00 (R$ 200,00 com o desconto zerado).
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando('WHERE T218_Id = 7 AND', array())
    ->quando('FROM T219 LEFT JOIN T225', array(array('T219_Id' => '81'), array('T219_Id' => '82')))
    ->quando('SELECT T219_Id, T219_Percentual_Desconto_Bruto FROM T219', array(array('T219_Id' => '81', 'T219_Percentual_Desconto_Bruto' => '0'), array('T219_Id' => '82', 'T219_Percentual_Desconto_Bruto' => '0')))
    ->quando('SELECT T218_Valor_Total FROM T218 WHERE', array(array('T218_Valor_Total' => '200')))
    ->quando('(SELECT SUM(T223_Quantidade_Confirmada', array(array('T218_Valor_Total' => '90', 'servicos' => '10')))
    ->quando('SELECT T218_Valor_Total, T218_Valor_Frete', array(array('T218_Valor_Total' => '100', 'T218_Valor_Frete' => '5', 'T218_Valor_ST' => '0', 'T218_Valor_Total_IPI' => '0')))
    ->quando('FROM C004', array(array('C004_Tipo_Juros' => 'S', 'C004_Taxa_Juros' => '2', 'C004_Parcelas_Isentas_Juros' => '3')))
    ->quando('FROM T220 WHERE T220_T218_Id', array())
    ->quando('FROM D031', array(array('D031_Id' => '4', 'D031_Portador' => 'BOLETO')));
$comando = static fn (string $nome, array $post, ?BancoFalso $b = null, array $permissoes = array(170)): array => pedirJson('est', 'cotacoes', 'comando/' . $nome, post: $post + array('chave' => '700'), envio: true, permissoes: $permissoes, banco: $b ?? $banco());

// A barra da ficha traz os cinco comandos; a simulação é o rótulo de cada número de parcelas (form.php:3060-3075).
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $banco());
$comandos = array_column($ficha['comandos'] ?? array(), null, 'nome');
exigir($status === 200 && array_keys($comandos) === array('ipv', 'desconto', 'descontoReais', 'valorTotal', 'parcelas', 'adicionarParcela', 'gerarOc', 'importar', 'imprimir', 'email', 'whatsapp', 'analise', 'cancelar', 'mudarEmpresa', 'srm'), 'os comandos da ficha: ' . json_encode(array_keys($comandos)));
$simulacao = array_column(array_column($comandos['parcelas']['campos'], null, 'id')['parcelas']['opcoes'], 'rotulo', 'valor');
exigir($simulacao['0'] === 'A COMBINAR' && $simulacao['3'] === '03 x - 33,33 = 100,00' && $simulacao['4'] === '04 x - 27,00* = 108,00' && count($simulacao) === 25, 'a simulacao (90 + 10 de servicos, juros simples 2% depois de 3): ' . json_encode($simulacao));
exigir(!isset(array_column($comandos['parcelas']['campos'], null, 'id')['frete']), 'frete na primeira parcela so com a C031');

// 403 sem a C029 170; 404 de cotação de outra empresa.
[$status] = $comando('ipv', array('ipv' => '1,5'), null, array());
exigir($status === 403, 'ipv sem a C029: ' . $status);
[, $resposta] = $comando('ipv', array('chave' => '7', 'ipv' => '1,5'));
exigir(($resposta['ok'] ?? true) === false, 'cotacao de fora: ' . json_encode($resposta));

// IPV 1,5: preço = custo x 1,5 nos itens sem preço especial e sem OC (EST015.php:2200-2219).
[, $resposta, $b] = $comando('ipv', array('ipv' => '1,5'));
exigir(($resposta['ok'] ?? false) === true, 'aplica o ipv: ' . json_encode($resposta));
exigir(str_contains($b->passos[0] ?? '', 'SET T219_Valor_Preco_Unitario = T219_Valor_Custo_Unitario * 1.5,') && str_ends_with($b->passos[0], 'WHERE T219_Id = 81') && in_array(Fx\Prog\Est\Cotacaoprodutos\Itens::totalizar('82'), $b->passos, true) && in_array("CALL T218_Gravar_Totalizacao_3('700')", $b->passos, true), 'passos do ipv: ' . json_encode($b->passos));
[, $resposta] = $comando('ipv', array('ipv' => '0'));
exigir(isset($resposta['erros']['ipv']), 'ipv zero: ' . json_encode($resposta));
[, $resposta] = $comando('ipv', array('ipv' => '2'), $banco(array('FROM T219 LEFT JOIN T225' => array())));
exigir(($resposta['geral'] ?? '') === 'Não existem itens para aplicar o IPV', 'sem itens: ' . json_encode($resposta));

// Desconto de 10% sobre o preço de tabela (EST015.php:4893-4895) e sobre o preço do pedido (4912-4914).
[, $resposta, $b] = $comando('desconto', array('desconto' => '10,00000', 'base' => 'tabela'));
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0], 'T219_Valor_Preco_Unitario = T219_Valor_Preco_Original - (T219_Valor_Preco_Original * (10 / 100))'), 'desconto de tabela: ' . json_encode($b->passos));
[, , $b] = $comando('desconto', array('desconto' => '10', 'base' => 'pedido'));
exigir(str_contains($b->passos[0], 'T219_Valor_Preco_Unitario = T219_Valor_Preco_Unitario - (T219_Valor_Preco_Unitario * (10 / 100))'), 'desconto do pedido: ' . $b->passos[0]);

// R$ 20,00 de desconto num total de R$ 200,00 = 10%; definir o total em R$ 150,00 = 25%.
[, $resposta, $b] = $comando('descontoReais', array('valor' => '20,00'));
$depois = implode("\n", array_slice($b->passos, (int) array_search("CALL T218_Gravar_Totalizacao_3('700')", $b->passos, true)));
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0], 'T219_Percentual_Desconto = 0,') && str_contains($depois, 'T219_Percentual_Desconto = 10,'), 'desconto em reais: ' . json_encode($b->passos));
[, , $b] = $comando('valorTotal', array('valor' => '150,00'));
exigir(str_contains(implode("\n", $b->passos), 'T219_Percentual_Desconto = 25,'), 'definir total: ' . json_encode($b->passos));

// Gerar 3 parcelas de R$ 100,00 a 30 dias, de 30 em 30: isentas de juros, a sobra na primeira.
$gerar = array('parcelas' => '3', 'primeiroTipo' => 'Dias', 'primeiro' => '30', 'diasTipo' => 'I', 'dias' => '30', 'portador' => '4');
[, $resposta, $b] = $comando('parcelas', $gerar);
exigir(($resposta['ok'] ?? false) === true, 'gera as parcelas: ' . json_encode($resposta));
$inserts = array_values(array_filter($b->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T220')));
$em30 = date('Y-m-d', strtotime('+30 day'));
exigir(count($inserts) === 3
    && str_ends_with($inserts[0], "VALUES (700, 4, 1, 30, '" . $em30 . "', 0.00000, 0.00000, 33.34000)")
    && str_ends_with($inserts[1], 'VALUES (700, 4, 2, 60, DATE_ADD(CURRENT_DATE(), INTERVAL 60 DAY), 0.00000, 0.00000, 33.33000)')
    && str_ends_with($inserts[2], 'VALUES (700, 4, 3, 90, DATE_ADD(CURRENT_DATE(), INTERVAL 90 DAY), 0.00000, 0.00000, 33.33000)'), 'as parcelas: ' . json_encode($inserts));
exigir($b->passos[0] === 'DELETE FROM T220 WHERE T220_T218_Id = 700' && str_contains(implode("\n", $b->passos), "T218_Pgto_Parcelas = 3, T218_Pgto_Primeiro_Vcto_Tipo = 'Dias'"), 'refaz e guarda a escolha: ' . json_encode($b->passos));

// 4 parcelas passam das isentas: juros simples de 2% (100 x 1,08 / 4 = 27,00).
[, , $b] = $comando('parcelas', array('parcelas' => '4') + $gerar);
$inserts = array_values(array_filter($b->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T220')));
exigir(count($inserts) === 4 && str_ends_with($inserts[3], '2.00000, 2.00000, 27.00000)'), 'parcelas com juros: ' . json_encode($inserts));

// Dia fixo 10: a primeira em 30 dias, as outras no dia 10 dos meses seguintes.
[, , $b] = $comando('parcelas', array('parcelas' => '2', 'diasTipo' => 'F', 'dias' => '10') + $gerar);
$inserts = array_values(array_filter($b->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T220')));
exigir(count($inserts) === 2 && preg_match("/DATE_ADD\\('\\d{4}-\\d{2}-10', INTERVAL 1 MONTH\\)/", $inserts[1]) === 1, 'dia fixo: ' . json_encode($inserts));
[, $resposta] = $comando('parcelas', array('diasTipo' => 'F', 'dias' => '32') + $gerar);
exigir(($resposta['erros']['dias'] ?? '') === 'Por favor, insira um dia válido', 'dia fixo invalido: ' . json_encode($resposta));
[, $resposta] = $comando('parcelas', array('primeiroTipo' => 'Data', 'primeiro' => '01/01/2000') + $gerar);
exigir(isset($resposta['erros']['primeiro']), 'data passada: ' . json_encode($resposta));

// A COMBINAR apaga as parcelas (EST015.php:3730-3736).
[, $resposta, $b] = $comando('parcelas', array('parcelas' => '0'));
exigir(($resposta['ok'] ?? false) === true && $b->passos[0] === 'DELETE FROM T220 WHERE T220_T218_Id = 700' && count(array_filter($b->passos, static fn (string $s): bool => str_starts_with($s, 'INSERT'))) === 0, 'a combinar: ' . json_encode($b->passos));

// A lista das parcelas, filha da cotação.
[$status, , $b] = pedirJson('est', 'cotacoes', 'filha/parcelas/700', permissoes: array(170), banco: $banco());
exigir($status === 200 && str_contains($b->ultima('LIMIT'), 'T220_T218_Id') && str_contains($b->ultima('LIMIT'), 'T218_C004_Id = 3'), 'a lista de parcelas: ' . $status . ' ' . $b->ultima('LIMIT'));

echo "ok\n";
