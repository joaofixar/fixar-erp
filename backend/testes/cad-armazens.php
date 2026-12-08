<?php

// A tela cad/armazens, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'armazens', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista] = pedirJson('cad', 'armazens', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D146_Id', 'D146_Descricao', 'D146_Flag_Principal'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'armazens', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D146_Descricao', 'D146_Flag_Principal'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'armazens', 'form', post: array('D146_Descricao' => ''), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D146 '), 'a ficha grava na D146');

// Ticket 42: o Principal se edita na célula, como S/N.
[, $lista] = pedirJson('cad', 'armazens', permissoes: array(63));
$principal = array_values(array_filter($lista['colunas'], static fn ($c) => $c['id'] === 'D146_Flag_Principal'))[0] ?? array();
exigir(!empty($principal['editavel']) || isset($lista['editaveis']['D146_Flag_Principal']), 'o Principal é editável: ' . json_encode($principal));
