<?php

// A tela cad/perifericos (Periféricos, legado cad067) responde em JSON, mostra o tipo pelo nome,
// recusa impressora sem nome (src/hardness3/configuracoes/D175.php:5-10) e exclui.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'perifericos', permissoes: array());
exigir($status === 403, 'sem a C029 246 a tela recusa');

[$status, $lista, $banco] = pedirJson('cad', 'perifericos', permissoes: array(246));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Tipo Impressora', 'Nome da Impressora', 'Observação'), 'a lista leva as colunas: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir(str_contains($banco->ultima('CASE D175_Tipo_Impressora'), "WHEN 9 THEN 'Relatório'"), 'o tipo sai pelo nome, como o tipoImpressora() do legado');
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Nome', 'Id'), 'os filtros sao os do legado: ' . json_encode($lista['filtros'] ?? null));

[$status, $ficha] = pedirJson('cad', 'perifericos', 'form', permissoes: array(246));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D175_Nome', 'D175_Observacao', 'D175_Tipo_Impressora'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'perifericos', 'form', post: array('D175_Nome' => 'Zebra', 'D175_Observacao' => '', 'D175_Tipo_Impressora' => '6'), envio: true, permissoes: array(246));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D175 ') && str_contains($banco->passos[0], "'Zebra'"), 'a ficha grava na D175, com o nome como veio (uppercase false no form.php:40)');

[, $recusa, $banco] = pedirJson('cad', 'perifericos', 'form', post: array('D175_Nome' => '', 'D175_Observacao' => '', 'D175_Tipo_Impressora' => '6'), envio: true, permissoes: array(246));
exigir(($recusa['ok'] ?? null) === false && array_keys($recusa['erros'] ?? array()) === array('D175_Nome') && ($banco->passos[0] ?? '') === '', 'impressora sem nome nao grava');

// Exclui, como a coluna excluirLinha do legado (sem a linha na base, recusa em vez de 404).
[$status, $exclusao] = pedirJson('cad', 'perifericos', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(246));
exigir($status === 200 && ($exclusao['ok'] ?? null) === false, 'a tela exclui: ' . json_encode($exclusao));
