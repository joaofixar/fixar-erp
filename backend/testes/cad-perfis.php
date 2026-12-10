<?php

// A tela cad/perfis (Configuração > Usuários/Perfis, legado cad032GridPerfis e cad032FormCadastroPerfil):
// lista, ficha com o nome do perfil e a exclusão, que recusa o perfil em uso.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'perfis', permissoes: array());
exigir($status === 403, 'sem a C029 84 a tela recusa');
[$status] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', permissoes: array(86));
exigir($status === 403, 'a C029 86 (Usuário) não abre os perfis');

[$status, $lista, $banco] = pedirJson('cad', 'perfis', '', 'C021_Nome_Perfil=gerente', permissoes: array(84), banco: (new BancoFalso())->quando('FROM C021', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE'))));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('C021_Id', 'C021_Nome_Perfil') && array_column($lista['filtros'], 'id') === array('C021_Nome_Perfil'), 'a lista e o filtro do legado: ' . json_encode($lista['colunas']));
exigir(str_contains($banco->ultima('FROM C021'), "LIKE '%gerente%'"), 'o filtro procura pelo nome: ' . $banco->ultima('FROM C021'));

[$status, $ficha] = pedirJson('cad', 'perfis', 'form', permissoes: array(84));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('C021_Nome_Perfil'), 'a ficha leva o nome do perfil');

[, $gravou, $banco] = pedirJson('cad', 'perfis', 'form', post: array('C021_Nome_Perfil' => 'Caixa'), envio: true, permissoes: array(84));
exigir(($gravou['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "INSERT INTO C021 (C021_Nome_Perfil) VALUES ('CAIXA')", 'inclui o perfil: ' . ($banco->passos[0] ?? ''));
$perfil = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C021', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE')));
[, $gravou, $banco] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', post: array('C021_Nome_Perfil' => 'Gerência'), envio: true, permissoes: array(84), banco: $perfil());
exigir(($gravou['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "UPDATE C021 SET C021_Nome_Perfil = 'GERÊNCIA' WHERE C021_Id = '5'", 'renomeia o perfil: ' . ($banco->passos[0] ?? ''));
[, $recusa] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', post: array('C021_Nome_Perfil' => ''), envio: true, permissoes: array(84), banco: $perfil());
exigir(array_keys($recusa['erros'] ?? array()) === array('C021_Nome_Perfil'), 'o nome é obrigatório (configuracoes/C021.php)');

// A exclusão confere as colunas _C021_Id da base (C019 usuário × empresa, C030 opções...).
$referencias = static fn (BancoFalso $banco): BancoFalso => $banco->quando('INFORMATION_SCHEMA', array(
    array('TABLE_NAME' => 'C019', 'COLUMN_NAME' => 'C019_C021_Id', 'TABLE_COMMENT' => 'Usuários x Empresas'),
    array('TABLE_NAME' => 'C030', 'COLUMN_NAME' => 'C030_C021_Id', 'TABLE_COMMENT' => ''),
));
[, $ficha] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', permissoes: array(84), banco: $perfil());
exigir(in_array('excluir', array_column($ficha['comandos'] ?? array(), 'nome'), true), 'a ficha tem Excluir');
[, $exclusao, $banco] = pedirJson('cad', 'perfis', 'comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $referencias($perfil())->quando('FROM C019 WHERE C019_C021_Id', array(array('1' => '1'))));
exigir(($exclusao['ok'] ?? null) === false && str_contains($exclusao['geral'] ?? '', 'C019 - Usuários x Empresas') && $banco->passos === array(), 'o perfil ligado a um usuário não sai: ' . json_encode($exclusao));
[, $exclusao, $banco] = pedirJson('cad', 'perfis', 'comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $referencias($perfil()));
exigir(($exclusao['ok'] ?? null) === true && in_array('DELETE FROM C021 WHERE C021_Id = 5', $banco->passos, true), 'o perfil sem uso sai: ' . json_encode($exclusao) . json_encode($banco->passos));
