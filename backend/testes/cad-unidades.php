<?php

// A tela cad/unidades, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'unidades', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista] = pedirJson('cad', 'unidades', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D037_Unidade', 'D037_Descricao_Unidade', 'D037_Variacao_Unidade'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'unidades', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D037_Unidade', 'D037_Descricao_Unidade', 'D037_Variacao_Unidade'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'unidades', 'form', post: array('D037_Unidade' => 'A', 'D037_Descricao_Unidade' => 'A', 'D037_Variacao_Unidade' => ''), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D037 '), 'a ficha grava na D037');
