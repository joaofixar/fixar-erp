<?php

// A tela fis/observacoesfiscais, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'observacoesfiscais', permissoes: array());
exigir($status === 403, 'sem a C029 254 a tela recusa');

[$status, $lista] = pedirJson('fis', 'observacoesfiscais', permissoes: array(254));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D188_Codigo_Observacao', 'D188_Descricao_Observacao', 'D189_Codigo_Ajuste'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('fis', 'observacoesfiscais', 'form', permissoes: array(254));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D188_Codigo_Observacao', 'D188_Descricao_Observacao', 'D188_D189_Id'), 'a ficha leva os campos, com a busca do ajuste');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('fis', 'observacoesfiscais', 'form', post: array('D188_Codigo_Observacao' => '', 'D188_Descricao_Observacao' => ''), envio: true, permissoes: array(254), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D188 '), 'a ficha grava na D188');

// A busca do ajuste mostra o código dele (a coluna título da fis/ajustesfiscais).
$comAjuste = (new BancoFalso())
    ->quando('FROM D188', array(array('D188_Id' => '4', 'D188_Codigo_Observacao' => 'OBS1', 'D188_Descricao_Observacao' => 'X', 'D188_D189_Id' => '9')))
    ->quando('FROM D189', array(array('D189_Id' => '9', 'D189_Codigo_Ajuste' => 'PR10000001')));
[, $ficha] = pedirJson('fis', 'observacoesfiscais', 'form', query: 'acaoId=4', permissoes: array(254), banco: $comAjuste);
$campos = array_column($ficha['campos'], null, 'id');
exigir(($campos['D188_D189_Id']['valor'] ?? '') === '9' && str_contains(json_encode($campos['D188_D189_Id'], JSON_UNESCAPED_UNICODE), 'PR10000001'), 'a busca mostra o código do ajuste: ' . json_encode($campos['D188_D189_Id'], JSON_UNESCAPED_UNICODE));
