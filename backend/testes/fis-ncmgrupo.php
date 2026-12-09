<?php

// A tela fis/ncmgrupo (prog/fis/fis004, ticket 43): NCM por grupo, na T025.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'ncmgrupo', permissoes: array());
exigir($status === 403, 'sem a C029 44 a tela recusa');

[$status, $lista] = pedirJson('fis', 'ncmgrupo', permissoes: array(44));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D005_Classificacao_Fiscal', 'D002_Descricao_Produto', 'D015_Nome_Grupo'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('fis', 'ncmgrupo', 'form', permissoes: array(44));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('T025_D005_Id', 'T025_D002_Id', 'T025_D015_Id', 'T025_D024_Id'), 'a ficha leva os campos, com a busca do fornecedor');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('fis', 'ncmgrupo', 'form', post: array('T025_D005_Id' => '1', 'T025_D002_Id' => '1', 'T025_D015_Id' => '1'), envio: true, permissoes: array(44), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO T025 '), 'a ficha grava na T025');

// T025.php: NCM, subgrupo e aplicação são obrigatórios (rVerificaFK recusa o vazio).
[, $resposta, $banco] = pedirJson('fis', 'ncmgrupo', 'form', post: array('T025_D005_Id' => '1'), envio: true, permissoes: array(44), banco: new BancoFalso(array(array('existe' => '1'))));
exigir(isset($resposta['erros']['T025_D002_Id'], $resposta['erros']['T025_D015_Id']) && $banco->passos === array(), 'sem subgrupo e aplicação não grava: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
