<?php

// Ticket 19, parte 3: Importar itens de outra cotação (comando da ficha de est/cotacoes).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Cotacoes\Importar;

// A cotação 700 é da empresa 3; a 650 tem dois itens, todos com cadastro na empresa 3.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando('t2.D009_Id IS NULL', array())
    ->quando('SELECT COUNT(*) AS n FROM T219', array(array('n' => '2')));
$importar = static fn (string $origem, ?BancoFalso $b = null, array $permissoes = array(170)): array => pedirJson('est', 'cotacoes', 'comando/importar', post: array('chave' => '700', 'origem' => $origem), envio: true, permissoes: $permissoes, banco: $b ?? $banco());

[, $resposta, $b] = $importar('650');
exigir(($resposta['ok'] ?? false) === true, 'importa: ' . json_encode($resposta));
$insert = (string) ($b->passos[0] ?? '');
exigir(str_starts_with($insert, 'INSERT INTO T219 (') && str_contains($insert, 'SELECT T219_D005_Id, T219_D037_Id, T219_D006_Id, 700, T219_D024_Id, t2.D009_Id')
    && str_contains($insert, 'AND t2.D009_C004_Id = 3') && str_contains($insert, 'JOIN T218 AS D ON D.T218_Id = 700 WHERE T219_T218_Id = 650')
    && str_contains($insert, "IF(D009_Origem_Preco(T219_D009_Id, D.T218_D024_Id, IF(D.T218_Flag_Revenda_Consumidor = 'C', 1, 0)) = 'O', D009_Preco_Unitario("), 'o insert dos itens (EST015.php:2289-2351): ' . $insert);
exigir(in_array("CALL T218_Gravar_Totalizacao_3('700')", $b->passos, true) && str_contains(implode("\n", $b->passos), 'SET T219_Item = (@fx_item := @fx_item + 1) WHERE T219_T218_Id = 700'), 'totaliza e numera: ' . json_encode($b->passos));

[, $resposta] = $importar('');
exigir(($resposta['erros']['origem'] ?? '') === Importar::ORIGEM, 'sem origem: ' . json_encode($resposta));
[, $resposta, $b] = $importar('650', $banco(array('t2.D009_Id IS NULL' => array(array('T219_Codigo_Produto' => 'P10', 'T219_Descricao_Produto' => 'PARAFUSO')))));
exigir(($resposta['geral'] ?? '') === Importar::SEM_CADASTRO . 'P10 - PARAFUSO' && !str_contains(implode("\n", $b->passos), 'INSERT'), 'item sem cadastro: ' . json_encode($resposta));
[, $resposta] = $importar('650', $banco(array('SELECT COUNT(*) AS n FROM T219' => array(array('n' => '0')))));
exigir(($resposta['geral'] ?? '') === Importar::SEM_ITENS, 'origem vazia: ' . json_encode($resposta));
[$status] = $importar('650', null, array());
exigir($status === 403, 'importar sem a C029: ' . $status);

echo "ok\n";
