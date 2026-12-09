<?php

// A tela fis/ajustesfiscais, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'ajustesfiscais', permissoes: array());
exigir($status === 403, 'sem a C029 254 a tela recusa');

[$status, $lista] = pedirJson('fis', 'ajustesfiscais', permissoes: array(254));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D018_UF', 'D189_Codigo_Ajuste', 'D189_Descricao_Ajuste'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('fis', 'ajustesfiscais', 'form', permissoes: array(254));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D189_D018_Id', 'D189_Codigo_Ajuste', 'D189_Descricao_Ajuste'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('fis', 'ajustesfiscais', 'form', post: array('D189_D018_Id' => '', 'D189_Codigo_Ajuste' => '', 'D189_Descricao_Ajuste' => ''), envio: true, permissoes: array(254), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D189 '), 'a ficha grava na D189');
