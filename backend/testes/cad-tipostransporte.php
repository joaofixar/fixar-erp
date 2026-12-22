<?php

// A tela cad/tipostransporte, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'tipostransporte', permissoes: array());
exigir($status === 403, 'sem a C029 92 a tela recusa');

[$status, $lista] = pedirJson('cad', 'tipostransporte', permissoes: array(92));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D036_Id', 'D036_Tipo_Transporte', 'D036_Flag_Correios'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'tipostransporte', 'form', permissoes: array(92));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D036_Tipo_Transporte', 'D036_Flag_Correios', 'D036_Descricao_Ecommerce'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'tipostransporte', 'form', post: array('D036_Tipo_Transporte' => '', 'D036_Flag_Correios' => '', 'D036_Descricao_Ecommerce' => ''), envio: true, permissoes: array(92), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D036 '), 'a ficha grava na D036');

// Registro em uso não se exclui (Servico\Exclusao).
$emUso = (new BancoFalso())->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'T999', 'COLUMN_NAME' => 'T999_D036_Id', 'TABLE_COMMENT' => '')))->quando('SELECT * FROM ', array(array('existe' => '1')))->quando('SELECT 1 FROM ', array(array('1' => '1')));
[, $r, $banco] = pedirJson('cad', 'tipostransporte', 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: array(92), banco: $emUso);
exigir(($r['ok'] ?? null) !== true && !str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'encontrad') && !in_array('DELETE FROM D036 WHERE D036_Id = 2', $banco->passos, true), 'em uso não se exclui: ' . json_encode($r));

echo "ok\n";
