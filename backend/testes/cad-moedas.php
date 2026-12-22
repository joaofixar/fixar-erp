<?php

// A tela cad/moedas, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'moedas', permissoes: array());
exigir($status === 403, 'sem a C029 194 a tela recusa');

[$status, $lista] = pedirJson('cad', 'moedas', permissoes: array(194));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D044_Id', 'D044_Moeda', 'D044_Simbolo'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'moedas', 'form', permissoes: array(194));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D044_Moeda', 'D044_Simbolo'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'moedas', 'form', post: array('D044_Moeda' => '', 'D044_Simbolo' => ''), envio: true, permissoes: array(194), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D044 '), 'a ficha grava na D044');

// Registro em uso não se exclui (Servico\Exclusao).
$emUso = (new BancoFalso())->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'T999', 'COLUMN_NAME' => 'T999_D044_Id', 'TABLE_COMMENT' => '')))->quando('SELECT * FROM ', array(array('existe' => '1')))->quando('SELECT 1 FROM ', array(array('1' => '1')));
[, $r, $banco] = pedirJson('cad', 'moedas', 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: array(194), banco: $emUso);
exigir(($r['ok'] ?? null) !== true && !str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'encontrad') && !in_array('DELETE FROM D044 WHERE D044_Id = 2', $banco->passos, true), 'em uso não se exclui: ' . json_encode($r));

echo "ok\n";
