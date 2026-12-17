<?php

// Ticket 21, parte 1: os documentos da cotação (T221), filha de est/cotacoes: anexar, abrir e excluir.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Cotacaodocumentos\Regras;
use Fx\Prog\Est\Cotacaodocumentos\Tela;

// A cotação 700 é da empresa 3; o documento 40 é dela.
$banco = static fn (string $novo = '0', array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1')), $novo))
    ->quando('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando('FROM T221 JOIN T218 ON T218_Id = T221_T218_Id WHERE T221_Id = 40 AND T218_C004_Id = 3', array(array('1' => '1')))
    ->quando('FROM T221 JOIN T218 ON T218_Id = T221_T218_Id WHERE T221_Id', array())
    ->quando('SELECT T221_Nome_Arquivo FROM T221', array(array('T221_Nome_Arquivo' => 'proposta.pdf')))
    ->quando('FROM T221 WHERE T221_Id', array(array('T221_Id' => '40', 'T221_T218_Id' => '700', 'T221_Nome_Arquivo' => 'proposta.pdf')));
$dados = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-cotacaodocumentos-' . getmypid();
$origem = tempnam(sys_get_temp_dir(), 'fxd');
file_put_contents($origem, '%PDF proposta');
$pasta = $dados . '/cotacaoNovo';
register_shutdown_function(static function () use ($dados, $origem, $pasta): void {
    @array_map('unlink', glob($pasta . '/*') ?: array());
    @rmdir($pasta);
    @array_map('unlink', glob($dados . '/entregas/*') ?: array());
    @rmdir($dados . '/entregas');
    @rmdir($dados);
    @unlink($origem);
});

// A ficha da cotação leva a filha; a lista é da cotação e da empresa.
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $banco());
exigir($status === 200 && in_array('documentos', array_column($ficha['filhas'] ?? array(), 'id'), true), 'a filha documentos: ' . json_encode(array_column($ficha['filhas'] ?? array(), 'id')));
[$status, $lista, $b] = pedirJson('est', 'cotacoes', 'filha/documentos/700', permissoes: array(170), banco: $banco());
$sql = $b->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T221_T218_Id = '700'") && str_contains($sql, 'T218_C004_Id = 3'), 'a lista: ' . $status . ' ' . $sql);
exigir(array_column($lista['colunas'], 'rotulo') === array('Id', 'Arquivo', 'Descrição', 'Data UpLoad', 'Usuário'), 'as colunas (grid.php:1516-1521): ' . json_encode(array_column($lista['colunas'], 'rotulo')));

// Anexar: o arquivo é obrigatório e fica em cotacaoNovo/{id}.{ext}, com quem enviou e quando.
[$status, $form] = pedirJson('est', 'cotacoes', 'filha/documentos/700/form', permissoes: array(170), banco: $banco());
exigir($status === 200 && ($form['campos'][0]['tipo'] ?? '') === 'arquivo', 'o campo arquivo');
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/documentos/700/form', post: array('T221_Descricao' => 'PROPOSTA'), envio: true, permissoes: array(170), banco: $banco('40'), dados: $dados);
exigir($b->passos === array() && ($resposta['erros'][Regras::CAMPO_ARQUIVO] ?? '') === Regras::SEM_ARQUIVO, 'sem arquivo nao inclui: ' . json_encode($resposta));
$arquivo = array(Regras::CAMPO_ARQUIVO => array('nome' => 'proposta.pdf', 'origem' => $origem));
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'filha/documentos/700/form', post: array('T221_Descricao' => 'PROPOSTA'), envio: true, permissoes: array(170), banco: $banco('40'), arquivos: $arquivo, dados: $dados, usuario: 7);
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0] ?? '', "'proposta.pdf'") && str_contains($b->passos[0], "'700'"), 'inclui com o nome e a cotacao: ' . json_encode($b->passos));
exigir(in_array('UPDATE T221 SET T221_C007_Id = 7, T221_Data_Hora_Upload = NOW() WHERE T221_Id = 40', $b->passos, true), 'quem enviou e quando: ' . json_encode($b->passos));
exigir(file_get_contents($pasta . '/40.pdf') === '%PDF proposta', 'o arquivo fica em cotacaoNovo');

// Abrir: entrega o arquivo; sem ele, avisa; de outra empresa, não abre.
[, $aberto] = pedirJson('est', 'cotacoes', 'filha/documentos/700/comando/' . Tela::ABRIR, post: array('chave' => '40'), envio: true, permissoes: array(170), banco: $banco(), entregas: $dados . '/entregas', dados: $dados);
exigir(($aberto['ok'] ?? false) === true && isset($aberto['arquivo']['rota']), 'abrir entrega o documento: ' . json_encode($aberto));
[, $semArquivo] = pedirJson('est', 'cotacoes', 'filha/documentos/700/comando/' . Tela::ABRIR, post: array('chave' => '40'), envio: true, permissoes: array(170), banco: $banco(), dados: $dados . '/outra');
exigir(($semArquivo['geral'] ?? '') === Tela::SEM_ARQUIVO, 'sem o arquivo abrir avisa: ' . json_encode($semArquivo));
[, $outra] = pedirJson('est', 'cotacoes', 'filha/documentos/700/comando/' . Tela::ABRIR, post: array('chave' => '41'), envio: true, permissoes: array(170), banco: $banco(), entregas: $dados . '/entregas', dados: $dados);
exigir(($outra['ok'] ?? true) === false, 'documento de outra empresa nao abre: ' . json_encode($outra));

// Excluir (grid.php:1515) e 403 sem a C029 170.
[, $exclusao, $b] = pedirJson('est', 'cotacoes', 'filha/documentos/700/comando/excluir', post: array('chave' => '40', 'confirmado' => 'S'), envio: true, permissoes: array(170), banco: $banco());
exigir(($exclusao['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'DELETE FROM T221'), 'exclui: ' . json_encode($exclusao) . ' ' . json_encode($b->passos));
[$status] = pedirJson('est', 'cotacoes', 'filha/documentos/700', permissoes: array(), banco: $banco());
exigir($status === 403, 'sem a C029 170: ' . $status);

echo "ok\n";
