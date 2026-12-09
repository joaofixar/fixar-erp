<?php

// A tela fis/regrasvenda (prog/fis/fis001, fis001GridRegras e fis001form02; ticket 43): a lista com os
// rótulos do legado e a ficha da D137, com as UFs conferidas na D018.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'regrasvenda', permissoes: array());
exigir($status === 403, 'sem a C029 41 a tela recusa');

[$status, $lista, $banco] = pedirJson('fis', 'regrasvenda', permissoes: array(41));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'CFOP', 'Descrição', 'Prioridade', 'Pessoa', 'Reg. Tributário', 'Tipo Contribuinte', 'Dentro/Fora Estado', 'Estados Específicos', 'UF tem ST?', 'NCM tem ST?', 'Tipo Produto', 'Destino', 'Inativar'), 'a lista: ' . json_encode(array_column($lista['colunas'], 'rotulo'), JSON_UNESCAPED_UNICODE));
exigir(str_contains($banco->ultima('FROM D137'), 'left join D006 on D006_Id=D137_D006_Id'), 'a lista junta a CFOP');
[, , $banco] = pedirJson('fis', 'regrasvenda', query: 'D137_Pessoa_Fisica_Juridica=PJ', permissoes: array(41));
exigir(str_contains($banco->ultima('FROM D137'), "'PJ'"), 'o filtro de pessoa usa o valor que a ficha grava: ' . $banco->ultima('FROM D137'));

[$status, $ficha] = pedirJson('fis', 'regrasvenda', 'form', permissoes: array(41));
$campos = array_column($ficha['campos'], null, 'id');
exigir($status === 200 && count($campos) === 27 && isset($campos['D137_Flag_Destino_Produto']['opcoes']) && ($campos['D137_D006_Id']['obrigatorio'] ?? false), 'a ficha leva os 27 campos e a CFOP é obrigatória');

$envio = array('D137_D006_Id' => '5', 'D137_Flag_Cabecalho_Item' => 'I', 'D137_Flag_Inativar' => 'N', 'D137_Estados_Especificos' => 'PR,XX');
$ufs = (new BancoFalso(array(array('existe' => '1'))))->quando('FROM D018', array(array('achadas' => '1')));
[, $resposta, $banco] = pedirJson('fis', 'regrasvenda', 'form', post: $envio, envio: true, permissoes: array(41), banco: $ufs);
exigir(isset($resposta['erros']['D137_Estados_Especificos']) && $banco->passos === array(), 'UF que não está na D018 recusa (FIS001.php:13): ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
$ufs = (new BancoFalso(array(array('existe' => '1'))))->quando('FROM D018', array(array('achadas' => '2')));
[$status, $resposta, $banco] = pedirJson('fis', 'regrasvenda', 'form', post: array('D137_Estados_Especificos' => 'PR,SC') + $envio, envio: true, permissoes: array(41), banco: $ufs);
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D137 '), 'com as UFs certas grava: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
