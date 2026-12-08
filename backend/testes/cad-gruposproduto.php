<?php

// A tela cad/gruposproduto, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'gruposproduto', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista] = pedirJson('cad', 'gruposproduto', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D003_Id', 'D003_Nome_Linha'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'gruposproduto', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D003_Nome_Linha', 'D003_Integrado_Tray'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'gruposproduto', 'form', post: array('D003_Nome_Linha' => '', 'D003_Integrado_Tray' => ''), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D003 '), 'a ficha grava na D003');

// Ticket 41: gravar marca o grupo para a Tray reenviar, também na alteração.
[$status, , $banco] = pedirJson('cad', 'gruposproduto', 'form', query: 'acaoId=5', post: array('D003_Nome_Linha' => 'FIXADORES'), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('D003_Id' => '5', 'existe' => '1'))));
exigir(str_contains(implode(' ', $banco->passos), "D003_Integrado_Tray = 'N'"), 'a alteração grava Integrado_Tray = N: ' . json_encode($banco->passos));
