<?php

// A tela cad/tiposagenda, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'tiposagenda', permissoes: array());
exigir($status === 403, 'sem a C029 204 a tela recusa');

[$status, $lista] = pedirJson('cad', 'tiposagenda', permissoes: array(204));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D155_Id', 'D155_Tipo', 'D155_Flag_Ativo'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'tiposagenda', 'form', permissoes: array(204));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D155_Tipo', 'D155_Flag_Ativo'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'tiposagenda', 'form', post: array('D155_Tipo' => '', 'D155_Flag_Ativo' => ''), envio: true, permissoes: array(204), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D155 '), 'a ficha grava na D155');

// O legado não exclui o tipo de agenda: desativa pelo Ativo, editável na lista.
[, $lista] = pedirJson('cad', 'tiposagenda', permissoes: array(204));
$ativo = array_column($lista['colunas'], null, 'id')['D155_Flag_Ativo'] ?? array();
exigir(!empty($ativo['editavel']), 'o Ativo edita na lista: ' . json_encode($ativo));
[$status, $r] = pedirJson('cad', 'tiposagenda', 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: array(204));
exigir(($r['ok'] ?? null) !== true, 'a tela não exclui: ' . $status);

echo "ok\n";
