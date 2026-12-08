<?php

// A tela cad/marcas, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'marcas', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista] = pedirJson('cad', 'marcas', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D082_Id', 'D082_Marca', 'C008_Tipo', 'D082_Percentual_Acrescimo', 'D082_Flag_Ativo'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'marcas', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D082_C008_Id', 'D082_Marca', 'D082_Codigo_Padrao', 'D082_Percentual_Acrescimo', 'D082_Flag_Ativo'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'marcas', 'form', post: array('D082_C008_Id' => '', 'D082_Marca' => '', 'D082_Codigo_Padrao' => '', 'D082_Percentual_Acrescimo' => '', 'D082_Flag_Ativo' => ''), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D082 '), 'a ficha grava na D082');

// Ticket 41: o Ativo se edita na célula e no editar todos, como no legado.
[, $lista] = pedirJson('cad', 'marcas', permissoes: array(63));
$ativo = array_values(array_filter($lista['colunas'], static fn ($c) => $c['id'] === 'D082_Flag_Ativo'))[0] ?? array();
exigir(!empty($ativo['editavel']) || isset($lista['editaveis']['D082_Flag_Ativo']), 'o Ativo é editável: ' . json_encode($ativo) . json_encode($lista['editaveis'] ?? null));
