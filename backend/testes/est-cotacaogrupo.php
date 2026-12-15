<?php

// Ticket 19, parte 1: os itens das cotações do grupo (est/cotacaogrupo, filha de est/cotacoes pelo
// vínculo do grupo), o comprar editável e os comandos Marcar melhor preço e Marcar melhor prazo.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Cotacaogrupo\Melhores;

// O passo que marca o comprar 'S'.
$comprar = static fn (BancoFalso $b): string => (string) current(array_filter($b->passos, static fn (string $s): bool => str_contains($s, "SET T219_Flag_Comprar = 'S'")));

// A cotação 700, da empresa 3, está no grupo 55 com a 701 (outro fornecedor).
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T218_Grupo FROM T218', array(array('T218_Grupo' => '55')))
    ->quando('SELECT T219_Id, T219_Codigo_Produto', array(
        array('T219_Id' => '81', 'T219_Codigo_Produto' => 'A1', 'T219_T006_Id' => '0', 'T219_T004_Id' => '0', 'T219_Valor_Custo_Unitario' => '10', 'T219_Valor_Preco_Venda' => '0', 'T219_Observacao_Entrega' => '5 DIAS'),
        array('T219_Id' => '91', 'T219_Codigo_Produto' => 'A1', 'T219_T006_Id' => '0', 'T219_T004_Id' => '0', 'T219_Valor_Custo_Unitario' => '9', 'T219_Valor_Preco_Venda' => '0', 'T219_Observacao_Entrega' => '7 DIAS'),
        array('T219_Id' => '92', 'T219_Codigo_Produto' => 'B2', 'T219_T006_Id' => '0', 'T219_T004_Id' => '0', 'T219_Valor_Custo_Unitario' => '0', 'T219_Valor_Preco_Venda' => '0', 'T219_Observacao_Entrega' => '1 DIA'),
    ))
    ->quando('FROM T225 WHERE T225_T219_Id = 91', array(array('1' => '1')))
    ->quando('FROM T225', array());

// A ficha leva a filha Grupo, ligada pelo grupo e não por uma coluna.
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $banco());
exigir($status === 200 && in_array('/fx/est/cotacoes/filha/grupo/700/', array_column($ficha['filhas'] ?? array(), 'rota'), true), 'a filha do grupo: ' . json_encode($ficha['filhas'] ?? $ficha));

// A lista: os itens das cotações do grupo da 700, da empresa, sem as perdidas; não inclui; o comprar se edita.
[$status, $lista, $b] = pedirJson('est', 'cotacoes', 'filha/grupo/700', permissoes: array(170), banco: $banco());
$sql = $b->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T219_T218_Id IN (SELECT G.T218_Id FROM T218 AS G JOIN T218 AS P ON P.T218_Grupo = G.T218_Grupo WHERE P.T218_Id = '700'") && str_contains($sql, 'T218_C004_Id = 3'), 'a lista do grupo: ' . $status . ' ' . $sql);
exigir(($lista['incluir']['ok'] ?? $lista['incluir'] ?? null) !== true && json_encode($lista['incluir']) !== 'true', 'o grupo nao inclui: ' . json_encode($lista['incluir'] ?? null));
exigir(array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id') === array('T219_Flag_Comprar'), 'o comprar se edita: ' . json_encode(array_column($lista['colunas'], 'id')));
[$status] = pedirJson('est', 'cotacoes', 'filha/grupo/700', permissoes: array(), banco: $banco());
exigir($status === 403, 'grupo sem a C029 170: ' . $status);

// Comprar na célula: grava o item do grupo; o que já tem OC é recusado.
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/grupo/700/celula', post: array('chave' => '81', 'campo' => 'T219_Flag_Comprar', 'valor' => 'S'), envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T219_Flag_Comprar"), 'comprar o 81: ' . json_encode($resposta) . ' ' . json_encode($b->passos));
exigir(str_contains($b->ultima('SELECT 1 FROM T219 WHERE T219_Id'), 'T219_T218_Id IN (SELECT G.T218_Id'), 'o item tem de ser do grupo: ' . $b->ultima('SELECT 1 FROM T219 WHERE T219_Id'));
[, $resposta] = pedirJson('est', 'cotacoes', 'filha/grupo/700/celula', post: array('chave' => '91', 'campo' => 'T219_Flag_Comprar', 'valor' => 'S'), envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['ok'] ?? true) === false && str_contains((string) ($resposta['erro'] ?? ''), 'ordem de compra'), 'item com OC: ' . json_encode($resposta));

// Os melhores: A1 tem custo 10 (5 dias) e 9 (7 dias); B2 sem custo fica de fora.
exigir(Melhores::melhores(array(
    array('T219_Id' => '81', 'T219_Codigo_Produto' => 'A1', 'T219_Valor_Custo_Unitario' => '10', 'T219_Observacao_Entrega' => '5 DIAS'),
    array('T219_Id' => '91', 'T219_Codigo_Produto' => 'A1', 'T219_Valor_Custo_Unitario' => '9', 'T219_Observacao_Entrega' => '7 DIAS'),
    array('T219_Id' => '93', 'T219_Codigo_Produto' => 'A1', 'T219_Valor_Custo_Unitario' => '9', 'T219_Valor_Preco_Venda' => '12', 'T219_Observacao_Entrega' => '5 DIAS'),
    array('T219_Id' => '92', 'T219_Codigo_Produto' => 'B2', 'T219_Valor_Custo_Unitario' => '0'),
)) === array(array('91'), array('93')), 'melhor preco 91 (custo 9; o 93 vende a 12), melhor prazo 93 (5 dias e custo 9, sem pedido de venda)');

// Marcar melhor preço: refaz os flags e marca o comprar pelos de melhor preço, sem OC.
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/grupo/700/comando/melhorPreco', post: array(), envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['ok'] ?? false) === true, 'marca melhor preco: ' . json_encode($resposta));
exigir(in_array("UPDATE T219 SET T219_Flag_Melhor_Preco = 'S' WHERE T219_Id IN (91)", $b->passos, true)
    && in_array("UPDATE T219 SET T219_Flag_Melhor_Prazo = 'S' WHERE T219_Id IN (81)", $b->passos, true)
    && str_contains($comprar($b), "T219_Flag_Melhor_Preco = 'S' AND T225_Id IS NULL")
    && str_contains($comprar($b), "T218_Grupo = '55' AND T218_C004_Id = 3"), 'passos do melhor preco: ' . json_encode($b->passos));
[, , $b] = pedirJson('est', 'cotacoes', 'filha/grupo/700/comando/melhorPrazo', post: array(), envio: true, permissoes: array(170), banco: $banco());
exigir(str_contains($comprar($b), "T219_Flag_Melhor_Prazo = 'S' AND T225_Id IS NULL"), 'melhor prazo: ' . $comprar($b));
[, $resposta] = pedirJson('est', 'cotacoes', 'filha/grupo/700/comando/melhorPreco', post: array(), envio: true, permissoes: array(170), banco: $banco(array('SELECT T218_Grupo FROM T218' => array(array('T218_Grupo' => '0')))));
exigir(($resposta['geral'] ?? '') === Melhores::SEM_GRUPO, 'cotacao sem grupo: ' . json_encode($resposta));

echo "ok\n";
