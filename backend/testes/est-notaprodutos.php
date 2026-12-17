<?php

// O item da nota (incluirProdutoNota, EST004.php:128; atualizarCamposProdutosNota, form_func-ajax.php:38).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Notaprodutos\Regras;
use Fx\Prog\Est\Notasrecebidas\Nota;

$produto = array(array(
    'D001_Codigo_Produto' => 'AF-1', 'D049_Codigo_Produto_Fornecedor' => 'FORN-9', 'D001_Descricao_Produto' => 'PARAFUSO',
    'D037_Id' => '3', 'D005_Classificacao_Fiscal' => '73181500', 'D049_Origem_Mercadoria' => '0', 'D149_Aliquota_IPI' => '5',
));
$nota = static fn (array $flags = array()): BancoFalso => (new BancoFalso(array(array('T014_T013_Id' => '900', 'D001_Codigo_Produto' => 'AF-1'))))
    ->quando('D049_Codigo_Produto_Fornecedor', $produto)
    ->quando('T013_Aliquota_ICMS', array(array('T013_D006_Id' => '12', 'T013_Aliquota_ICMS' => '18')))
    ->quando('fx_nota', array(array_merge(array('T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N', 'T013_Flag_Estoque_Finalizado' => 'N'), $flags)))
    ->quando('T013_C004_Id = 3', array(array('T013_Id' => '900')));

[$status] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/form/calcular', post: array('campo' => 'T014_D009_Id'), envio: true, permissoes: array(), banco: $nota());
exigir($status === 403, 'sem a C029 21: ' . $status);

[, $calculo] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/form/calcular', post: array('campo' => 'T014_D009_Id', 'T014_D009_Id' => '40'), envio: true, permissoes: array(21, 189), banco: $nota());
$v = $calculo['valores'] ?? array();
exigir(($v['T014_D037_Id'] ?? '') === '3' && ($v['T014_Codigo_Produto_Fornecedor'] ?? '') === 'FORN-9' && ($v['T014_Classificacao_Fiscal'] ?? '') === '73181500', 'unidade, codigo do fornecedor e NCM: ' . json_encode($calculo));
exigir(($v['T014_D006_Id'] ?? '') === '12' && ($v['T014_Aliquota_ICMS'] ?? '') === '18', 'CFOP e ICMS da nota: ' . json_encode($v));

$item = array('T014_D009_Id' => '40', 'T014_Quantidade' => '2,000', 'T014_Valor_Custo_Unitario' => '10,5000');
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/form', post: $item, envio: true, permissoes: array(21, 189), banco: $nota());
exigir(($resposta['ok'] ?? false) === true, 'inclui: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_contains($banco->passos[0] ?? '', 'INSERT INTO T014 ') && str_contains($banco->passos[0], "'900'"), 'grava na nota da rota: ' . ($banco->passos[0] ?? ''));
foreach (array('T014_Codigo_Produto_Fornecedor = D049_Codigo_Produto_Fornecedor', "CALL T014_Gravar_Totalizacao('1')", "CALL T013_Gravar_Totalizacao('900')") as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de incluir sem ' . $trecho . ': ' . $passos);
}

[, $resposta] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/form', post: array('T014_Quantidade' => '0') + $item, envio: true, permissoes: array(21, 189), banco: $nota());
exigir(($resposta['erros']['T014_Quantidade'] ?? '') === Regras::QUANTIDADE, 'quantidade: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/form', post: $item, envio: true, permissoes: array(21, 189), banco: $nota(array('T013_Flag_Travar_Nota' => 'S', 'T013_Flag_Estoque_Finalizado' => 'S')));
exigir(($resposta['geral'] ?? '') === Nota::FINALIZADA && $banco->passos === array(), 'nota finalizada nao recebe item: ' . json_encode($resposta));

[$status] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/form', post: $item, envio: true, permissoes: array(21, 189), banco: (new BancoFalso())->quando('T013_C004_Id = 3', array()));
exigir($status === 404, 'nota de outra empresa: ' . $status);

$itemGravado = array(array('T014_Id' => '81', 'T014_T013_Id' => '900', 'T014_D009_Id' => '40'));
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/excluir', post: array('chave' => '81', 'confirmado' => 'S'), envio: true, permissoes: array(21, 189), banco: $nota()->quando('SELECT * FROM T014 WHERE', $itemGravado));
exigir(($resposta['ok'] ?? false) === true, 'exclui: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'DELETE FROM T001') && str_contains($passos, 'DELETE FROM T014A') && str_contains($passos, 'DELETE FROM T014') && str_contains($passos, "CALL T013_Gravar_Totalizacao('900')"), 'apaga historico, extensao e totaliza: ' . $passos);

echo "ok\n";
