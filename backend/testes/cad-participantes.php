<?php

// A tela cad/participantes (Nota Fiscal, legado cad068): os participantes autorizados no XML da nota,
// por empresa. CPF e CNPJ só conferem os dígitos quando preenchidos (configuracoes/C043.php:6-17).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'participantes', permissoes: array());
exigir($status === 403, 'sem a C029 266 a tela recusa');

[$status, $lista, $banco] = pedirJson('cad', 'participantes', permissoes: array(266));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('C043_Id', 'C043_Nome_Autorizado', 'C043_CNPJ', 'C043_CPF'), 'a lista leva as colunas');
exigir(str_contains($banco->ultima('SELECT C043_Id'), "C043_C004_Id = '3'"), 'a lista so mostra a empresa atual');

[$status, $ficha] = pedirJson('cad', 'participantes', 'form', permissoes: array(266));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('C043_Nome_Autorizado', 'C043_CPF', 'C043_CNPJ'), 'a ficha leva os campos');

$incluir = array('C043_Nome_Autorizado' => 'Contador', 'C043_CPF' => '', 'C043_CNPJ' => '11.222.333/0001-81');
[$status, $resposta, $banco] = pedirJson('cad', 'participantes', 'form', post: $incluir, envio: true, permissoes: array(266), banco: new BancoFalso(array(), '9'));
exigir($status === 200 && ($resposta['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO C043 '), 'a ficha grava na C043, com o CPF vazio: ' . json_encode($resposta));
exigir(in_array("UPDATE C043 SET C043_C004_Id = '3' WHERE C043_Id = '9'", $banco->passos, true), 'o incluido fica com a empresa atual: ' . implode("\n", $banco->passos));

[, $recusa, $banco] = pedirJson('cad', 'participantes', 'form', post: array('C043_CPF' => '111.111.111-12') + $incluir, envio: true, permissoes: array(266));
exigir(($recusa['ok'] ?? null) === false && array_keys($recusa['erros'] ?? array()) === array('C043_CPF') && ($banco->passos[0] ?? '') === '', 'CPF com digito errado nao grava: ' . json_encode($recusa));

// Registro de outra empresa: não grava nem exclui.
$deOutra = (new BancoFalso())->quando('C043_C004_Id AS empresa', array(array('empresa' => '5')));
[, $recusa, $banco] = pedirJson('cad', 'participantes', 'form', query: 'acaoId=4', post: $incluir, envio: true, permissoes: array(266), banco: $deOutra);
exigir(($recusa['ok'] ?? null) !== true && ($banco->passos[0] ?? '') === '', 'nao altera participante de outra empresa: ' . json_encode($recusa));
[$status, $exclusao, $banco] = pedirJson('cad', 'participantes', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: array(266), banco: (new BancoFalso())->quando('C043_C004_Id AS empresa', array(array('empresa' => '5')))->quando('FROM C043 WHERE C043_Id', array(array('C043_Id' => '4'))));
exigir($status === 200 && ($exclusao['ok'] ?? null) === false && ($banco->passos[0] ?? '') === '', 'nao exclui participante de outra empresa: ' . json_encode($exclusao));
