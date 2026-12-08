<?php

// A tela fis/paises (Países, legado fis009) responde em JSON e recusa país sem os quatro campos
// (src/hardness3/configuracoes/D030.php:2-13).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'paises', permissoes: array());
exigir($status === 403, 'sem a C029 85 a tela recusa');

[$status, $lista] = pedirJson('fis', 'paises', permissoes: array(85));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D030_Sigla_Pais', 'D030_Nome_Pais', 'D030_Codigo_Pais', 'D030_Codigo_Area'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('fis', 'paises', 'form', permissoes: array(85));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D030_Nome_Pais', 'D030_Sigla_Pais', 'D030_Codigo_Pais', 'D030_Codigo_Area'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('fis', 'paises', 'form', post: array('D030_Nome_Pais' => 'A', 'D030_Sigla_Pais' => 'A', 'D030_Codigo_Pais' => 'A', 'D030_Codigo_Area' => 'A'), envio: true, permissoes: array(85), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D030 '), 'a ficha grava na D030');

[, $recusa, $banco] = pedirJson('fis', 'paises', 'form', post: array('D030_Nome_Pais' => '', 'D030_Sigla_Pais' => '', 'D030_Codigo_Pais' => '', 'D030_Codigo_Area' => ''), envio: true, permissoes: array(85));
exigir(($recusa['ok'] ?? null) === false && array_keys($recusa['erros'] ?? array()) === array('D030_Nome_Pais', 'D030_Sigla_Pais', 'D030_Codigo_Pais', 'D030_Codigo_Area') && ($banco->passos[0] ?? '') === '', 'pais sem os quatro campos nao grava');

// Exclui, como a coluna excluirLinha do legado (sem a linha na base, recusa em vez de 404).
[$status, $exclusao] = pedirJson('fis', 'paises', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(85));
exigir($status === 200 && ($exclusao['ok'] ?? null) === false, 'a tela exclui: ' . json_encode($exclusao));
