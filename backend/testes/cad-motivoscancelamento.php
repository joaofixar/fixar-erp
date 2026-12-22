<?php

// A tela cad/motivoscancelamento, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'motivoscancelamento', permissoes: array());
exigir($status === 403, 'sem a C029 71 a tela recusa');

[$status, $lista] = pedirJson('cad', 'motivoscancelamento', permissoes: array(71));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D047_Id', 'D047_Descricao_Motivo', 'D047_Flag_Compra'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'motivoscancelamento', 'form', permissoes: array(71));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D047_Flag_Compra', 'D047_Descricao_Motivo'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'motivoscancelamento', 'form', post: array('D047_Flag_Compra' => '', 'D047_Descricao_Motivo' => ''), envio: true, permissoes: array(71), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D047 '), 'a ficha grava na D047');

// Com a conferência de volumes ligada na empresa entram a coluna e o campo Conferência (grid.php:16-18, form.php:52-58).
$conferencia = array('C031' => array('conferenciaVolumes' => 'S'));
[, $lista] = pedirJson('cad', 'motivoscancelamento', permissoes: array(71), hardness: $conferencia);
[, $ficha] = pedirJson('cad', 'motivoscancelamento', 'form', permissoes: array(71), hardness: $conferencia);
exigir(in_array('D047_Flag_Conferencia', array_column($lista['colunas'], 'id'), true) && in_array('D047_Flag_Conferencia', array_column($ficha['campos'], 'id'), true), 'a conferência aparece com a opção ligada');
exigir(str_contains(json_encode($lista['filtros'] ?? array()), 'D047_Descricao_Motivo') && !str_contains(json_encode($lista['filtros'] ?? array()), 'D131'), 'o filtro é da D047, não da D131 do legado: ' . json_encode($lista['filtros'] ?? null));

// Motivo em uso não se exclui.
$emUso = (new BancoFalso())->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'T005', 'COLUMN_NAME' => 'T005_D047_Id', 'TABLE_COMMENT' => '')))->quando('SELECT * FROM ', array(array('existe' => '1')))->quando('SELECT 1 FROM ', array(array('1' => '1')));
[, $r, $banco] = pedirJson('cad', 'motivoscancelamento', 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: array(71), banco: $emUso);
exigir(($r['ok'] ?? null) !== true && !str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'encontrad') && !in_array('DELETE FROM D047 WHERE D047_Id = 2', $banco->passos, true), 'motivo em uso não se exclui: ' . json_encode($r));

echo "ok\n";
