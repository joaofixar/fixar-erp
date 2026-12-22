<?php

// Configuração > Comercial > Variáveis IPV (T249, legado cad060GridMontagemIPV): só as da empresa
// atual, com os textos dos callbacks do legado e as células editáveis.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'variaveisipv', permissoes: array());
exigir($status === 403, 'sem a C029 197 a tela recusa');

[$status, $lista, $banco] = pedirJson('cad', 'variaveisipv', permissoes: array(197));
exigir($status === 200 && str_contains($banco->ultima('LIMIT 0'), "T249_C004_Id = '3'"), 'só as variáveis da empresa atual: ' . $banco->ultima('LIMIT 0'));

// Tipo e nível saem pelo nome, como os callbacks mostraTipoVariavel e nomeDoNivel.
$linha = array('T249_Id' => '1', 'T249_Descricao' => 'FRETE', 'T249_Aliquota' => '2.5', 'T249_Tipo' => '5', 'T249_Grupo' => 'IPV', 'T249_Nivel_Acesso' => '4', 'T249_Flag_Campo_Calculado' => 'S', 'T249_Flag_Altera_Preco' => 'N');
[, $lista] = pedirJson('cad', 'variaveisipv', permissoes: array(197), banco: (new BancoFalso())->quando('LIMIT 0', array($linha)));
$celulas = array_combine(array_column($lista['colunas'], 'id'), $lista['linhas'][0]['celulas'] ?? array());
exigir(($celulas['T249_Tipo'] ?? '') === 'TAXA PORTADOR' && ($celulas['T249_Nivel_Acesso'] ?? '') === 'Diretor', 'tipo e nível pelo nome: ' . json_encode($celulas));
$editaveis = array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id');
exigir(array_intersect(array('T249_Descricao', 'T249_Aliquota', 'T249_Tipo', 'T249_Grupo', 'T249_Nivel_Acesso'), $editaveis) === array('T249_Descricao', 'T249_Aliquota', 'T249_Tipo', 'T249_Grupo', 'T249_Nivel_Acesso'), 'as células editam como no legado: ' . json_encode($editaveis));

// A inclusão grava a empresa atual (form_func-ajax.php:11).
[$status, , $banco] = pedirJson('cad', 'variaveisipv', 'form', post: array('T249_Descricao' => 'FRETE', 'T249_Grupo' => 'IPV'), envio: true, permissoes: array(197));
exigir($status === 200 && in_array("UPDATE T249 SET T249_C004_Id = '3' WHERE T249_Id = '1'", $banco->passos, true), 'a variável incluída fica com a empresa atual: ' . json_encode($banco->passos));

// A variável de outra empresa não abre.
[$status] = pedirJson('cad', 'variaveisipv', 'form/9', permissoes: array(197), banco: (new BancoFalso())->quando('T249_C004_Id AS empresa', array(array('empresa' => '8'))));
exigir($status === 404 || $status === 403, 'variável de outra empresa não abre: ' . $status);

// Registro em uso não se exclui (Servico\Exclusao).
$emUso = (new BancoFalso())->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'T999', 'COLUMN_NAME' => 'T999_T249_Id', 'TABLE_COMMENT' => '')))->quando('T249_C004_Id AS empresa', array(array('empresa' => '3')))->quando('SELECT * FROM ', array(array('existe' => '1')))->quando('SELECT 1 FROM ', array(array('1' => '1')));
[, $r, $banco] = pedirJson('cad', 'variaveisipv', 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: array(197), banco: $emUso);
exigir(($r['ok'] ?? null) !== true && !str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'encontrad') && !in_array('DELETE FROM T249 WHERE T249_Id = 2', $banco->passos, true), 'em uso não se exclui: ' . json_encode($r));

echo "ok\n";
