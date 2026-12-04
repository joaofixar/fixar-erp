<?php

// A tela cad/grupos, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'grupos', permissoes: array());
exigir($status === 403, 'sem a C029 240 a tela recusa');

[$status, $lista] = pedirJson('cad', 'grupos', permissoes: array(240));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D046_Id', 'D046_Nome'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'grupos', 'form', permissoes: array(240));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D046_Nome'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'grupos', 'form', post: array('D046_Nome' => ''), envio: true, permissoes: array(240));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D046 '), 'a ficha grava na D046');
