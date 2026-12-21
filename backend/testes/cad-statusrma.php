<?php

// A tela cad/statusrma, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'statusrma', permissoes: array());
exigir($status === 403, 'sem a C029 216 a tela recusa');

[$status, $lista] = pedirJson('cad', 'statusrma', permissoes: array(216));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D162_Id', 'D162_Status'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'statusrma', 'form', permissoes: array(216));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D162_Status'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'statusrma', 'form', post: array('D162_Status' => ''), envio: true, permissoes: array(216), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D162 '), 'a ficha grava na D162');

// Registro em uso não se exclui (Servico\Exclusao).
$emUso = (new BancoFalso())->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'T999', 'COLUMN_NAME' => 'T999_D162_Id', 'TABLE_COMMENT' => '')))->quando('SELECT * FROM ', array(array('existe' => '1')))->quando('SELECT 1 FROM ', array(array('1' => '1')));
[, $r, $banco] = pedirJson('cad', 'statusrma', 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: array(216), banco: $emUso);
exigir(($r['ok'] ?? null) !== true && !str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'encontrad') && !in_array('DELETE FROM D162 WHERE D162_Id = 2', $banco->passos, true), 'em uso não se exclui: ' . json_encode($r));

echo "ok\n";
