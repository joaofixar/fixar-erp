<?php

// A cotação gera a OC, ticket 23: est015VerificaGerarOC e est015GerarOC. O item marcado e ainda
// sem T225 vira item da ordem; o que já tem OC fica de fora.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando('WHERE T218_Id = 7 AND', array())
    ->quando('fx_verificar_oc', array(array('itens' => '1', 'ordens' => '1', 'compradores' => 'Ana')))
    ->quando('fx_pre_cadastro_oc', array(array('pre' => '0')))
    ->quando('fx_venda_oc', array(array('T219_Codigo_Produto' => 'ABC', 'T219_T218_Id' => '700', 'T219_T006_Id' => '0', 'T219_T004_Id' => '0', 'T006_T219_Id' => '0')))
    ->quando('fx_documento_oc', array(array('D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_Cnpj' => '1', 'D024_Cpf' => '')))
    ->quando('fx_fiscal_oc', array(array('T219_Codigo_Produto' => 'ABC', 'T219_D006_Id' => '5', 'T219_D005_Id' => '9', 'T219_Flag_Origem_Produto' => '0')))
    ->quando('SELECT T225_Id FROM T225 WHERE T225_T224_Id', array(array('T225_Id' => '91')));
$comando = static fn (array $post = array(), ?BancoFalso $b = null, array $permissoes = array(170), array $hardness = array()): array => pedirJson('est', 'cotacoes', 'comando/gerarOc', post: $post + array('chave' => '700'), envio: true, permissoes: $permissoes, banco: $b ?? $banco(), hardness: $hardness);

[$status] = $comando(array(), null, array());
exigir($status === 403, 'gerar sem a C029: ' . $status);
[, $resposta] = $comando(array('chave' => '7'));
exigir(($resposta['ok'] ?? true) === false, 'cotacao de fora: ' . json_encode($resposta));

[, $resposta] = $comando(array(), $banco(array('fx_verificar_oc' => array(array('itens' => '0', 'ordens' => '0', 'compradores' => '')))));
exigir(($resposta['geral'] ?? '') === 'Não foi selecionado nenhum item para comprar.', 'sem item: ' . json_encode($resposta));

[, $resposta] = $comando(array(), $banco(array('fx_pre_cadastro_oc' => array(array('pre' => '1')))), array(170), array('C031' => array('permiteOrdemCompraProdutoPreCadastro' => 'N')));
exigir(($resposta['geral'] ?? '') === 'Não é possível gerar OC para itens em pré-cadastro', 'pre-cadastro: ' . json_encode($resposta));

[, $resposta] = $comando();
exigir(($resposta['ok'] ?? true) === false && str_contains((string) ($resposta['confirmar'] ?? ''), '1 ordens de compra') && str_contains((string) $resposta['confirmar'], 'Ana'), 'a pergunta: ' . json_encode($resposta));

[, $resposta, $b] = $comando(array('confirmado' => 'S'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && ($resposta['abrir']['rota'] ?? '') === '/fx/est/ordens/' && ($resposta['abrir']['chave'] ?? '') === '1', 'abre a ordem: ' . json_encode($resposta));
exigir(str_contains($passos, 'INSERT INTO T224') && str_contains($passos, 'T218_Id = 700') && str_contains($passos, 'T225_Id IS NULL') && str_contains($passos, "T219_Flag_Comprar = 'N'") && str_contains($passos, "T218_Flag_Perdido = 'F'") && str_contains($passos, "CALL T225_Gravar_Totalizacao('91')") && str_contains($passos, "CALL T224_Gravar_Totalizacao_3('1')"), 'a geracao: ' . $passos);

[, $resposta] = $comando(array('confirmado' => 'S'), $banco(array('fx_venda_oc' => array(array('T219_Codigo_Produto' => 'ABC', 'T219_T218_Id' => '700', 'T219_T006_Id' => '0', 'T219_T004_Id' => '4', 'T006_T219_Id' => '0')))));
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'vinculada a um orçamento'), 'sem pedido: ' . json_encode($resposta));

// Leitura que falha não é "sem linhas": recusa e não deixa nada gravado.
$falhou = static fn (): bool => false;
foreach (array('fx_verificar_oc', 'fx_pre_cadastro_oc', 'fx_venda_oc', 'fx_fiscal_oc', 'fx_documento_oc', 'SELECT T224_Grupo', 'fx_saldo_oc', 'SELECT T225_Id FROM T225 WHERE T225_T224_Id') as $trecho) {
    [, $resposta, $b] = $comando(array('confirmado' => 'S'), $banco(array($trecho => $falhou)), array(170), array('C031' => array('permiteOrdemCompraProdutoPreCadastro' => 'N')));
    exigir(($resposta['geral'] ?? '') === 'Não foi possível gravar na base local.' && !in_array('COMMIT', $b->passos, true), 'a leitura ' . $trecho . ' falhou: ' . json_encode($resposta));
}

// O saldo entra lido: o gatilho da T225 grava na D009 e recusa (1442) o INSERT que a leia.
[, , $b] = $comando(array('confirmado' => 'S'), $banco(array('fx_saldo_oc' => array(array('T219_Id' => '80', 'D009_Quantidade_Estoque_Liquido' => '4.500')))));
$insercao = current(array_filter($b->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T225 ')));
exigir(str_contains((string) $insercao, 'CASE T219_Id WHEN 80 THEN 4.500 END') && !str_contains((string) $insercao, 'D009 '), 'o saldo no item: ' . $insercao);

echo "ok\n";
