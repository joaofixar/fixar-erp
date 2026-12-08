<?php

// A tela cad/subgrupos, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'subgrupos', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista] = pedirJson('cad', 'subgrupos', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D003_Nome_Linha', 'D002_Id', 'D002_Descricao_Produto'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'subgrupos', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D002_D003_Id', 'D002_Descricao_Produto', 'D002_Integrado_Tray'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'subgrupos', 'form', post: array('D002_D003_Id' => '', 'D002_Descricao_Produto' => '', 'D002_Integrado_Tray' => ''), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D002 '), 'a ficha grava na D002');

// Ticket 41: a conversão (D002A) só aparece com a C031 utilizaQuantidadeConversao ligada.
$conversao = array('C031' => array('utilizaQuantidadeConversao' => 'S'));
[, $lista] = pedirJson('cad', 'subgrupos', permissoes: array(63), hardness: $conversao);
exigir(array_slice(array_column($lista['colunas'], 'id'), -2) === array('D002A_Utiliza_Conversao', 'D002A_Tolerancia_Conversao'), 'com a C031 ligada, a lista mostra a conversão');
[, $ficha] = pedirJson('cad', 'subgrupos', 'form', permissoes: array(63), hardness: $conversao);
exigir(array_slice(array_column($ficha['campos'], 'id'), -2) === array('D002A_Utiliza_Conversao', 'D002A_Tolerancia_Conversao'), 'com a C031 ligada, a ficha mostra a conversão');
[, $ficha] = pedirJson('cad', 'subgrupos', 'form', permissoes: array(63));
exigir(!in_array('D002A_Utiliza_Conversao', array_column($ficha['campos'], 'id'), true), 'sem a C031, a ficha não mostra a conversão');

// Gravar marca o sub-grupo para a Tray reenviar, também na alteração.
[$status, , $banco] = pedirJson('cad', 'subgrupos', 'form', query: 'acaoId=5', post: array('D002_Descricao_Produto' => 'PARAFUSOS'), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('D002_Id' => '5', 'existe' => '1'))));
exigir(str_contains($banco->ultima('UPDATE D002') . implode(' ', $banco->passos), "D002_Integrado_Tray = 'N'"), 'a alteração grava Integrado_Tray = N: ' . json_encode($banco->passos));
