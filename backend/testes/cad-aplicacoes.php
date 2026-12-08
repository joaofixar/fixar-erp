<?php

// A tela cad/aplicacoes, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'aplicacoes', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista] = pedirJson('cad', 'aplicacoes', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D015_Nome_Grupo', 'D015_Codigo_Padrao', 'D015_Descricao_Padrao'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'aplicacoes', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D015_C008_Id', 'D015_Nome_Grupo', 'D015_Codigo_Padrao', 'D015_Descricao_Padrao'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'aplicacoes', 'form', post: array('D015_C008_Id' => '', 'D015_Nome_Grupo' => '', 'D015_Codigo_Padrao' => '', 'D015_Descricao_Padrao' => ''), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D015 '), 'a ficha grava na D015');
