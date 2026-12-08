<?php

// A tela cad/locacoes, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'locacoes', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista, $banco] = pedirJson('cad', 'locacoes', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D004_Id', 'D004_Local', 'D004_Flag_Somar_Estoque_Fisico', 'D004_Descricao', 'D146_Descricao', 'produtos'), 'a lista leva as colunas: ' . json_encode(array_column($lista['colunas'], 'id')));
$consulta = $banco->ultima('SEPARATOR');
exigir(str_contains($consulta, "D004_C004_Id = '3'") && str_contains($consulta, "IFNULL(D009_C004_Id, '3') = '3'") && str_contains($consulta, "SEPARATOR '; '"), 'a lista é da empresa atual e junta os produtos com ; : ' . $consulta);

[$status, $ficha] = pedirJson('cad', 'locacoes', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D004_Local', 'D004_Descricao', 'D004_Flag_Tipo', 'D004_D146_Id', 'D004_Flag_Somar_Estoque_Fisico', 'D004_Indicador_Propriedade'), 'a ficha leva os campos');

// Incluir pede a 262 (configuracoes/D004.php:11-26); a incluída fica com a empresa atual.
$envio = array('D004_Local' => 'A1', 'D004_Descricao' => '', 'D004_Flag_Tipo' => '1', 'D004_D146_Id' => '', 'D004_Flag_Somar_Estoque_Fisico' => 'S', 'D004_Indicador_Propriedade' => '');
[, $resposta, $banco] = pedirJson('cad', 'locacoes', 'form', post: $envio, envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir(($resposta['ok'] ?? null) === false && $banco->passos === array(), 'sem a 262 não inclui: ' . json_encode($resposta));
[$status, , $banco] = pedirJson('cad', 'locacoes', 'form', post: $envio, envio: true, permissoes: array(63, 262), banco: new BancoFalso(array(array('existe' => '1'))));
exigir(str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D004 ') && in_array("UPDATE D004 SET D004_C004_Id = '3' WHERE D004_Id = '1'", $banco->passos, true), 'com a 262 inclui na empresa atual: ' . json_encode($banco->passos));

// Alterar pede a 263; a locação de outra empresa não grava.
$daEmpresa = static fn (string $empresa) => (new BancoFalso(array(array('D004_Id' => '9', 'existe' => '1'))))->quando('D004_C004_Id AS empresa', array(array('empresa' => $empresa)));
[, $resposta, $banco] = pedirJson('cad', 'locacoes', 'form', query: 'acaoId=9', post: array('D004_Local' => 'B2'), envio: true, permissoes: array(63, 262), banco: $daEmpresa('3'));
exigir(($resposta['ok'] ?? null) === false && $banco->ultima('UPDATE D004') === '' && !in_array(true, array_map(static fn ($p) => str_starts_with($p, 'UPDATE D004'), $banco->passos), true), 'sem a 263 não altera: ' . json_encode($resposta));
[, , $banco] = pedirJson('cad', 'locacoes', 'form', query: 'acaoId=9', post: array('D004_Local' => 'B2'), envio: true, permissoes: array(63, 263), banco: $daEmpresa('3'));
exigir(str_starts_with($banco->passos[0] ?? '', 'UPDATE D004 SET D004_Local'), 'com a 263 altera: ' . json_encode($banco->passos));
[, , $banco] = pedirJson('cad', 'locacoes', 'form', query: 'acaoId=9', post: array('D004_Local' => 'B2'), envio: true, permissoes: array(63, 263), banco: $daEmpresa('5'));
exigir($banco->passos === array(), 'a locação de outra empresa não grava');

// Excluir pede a 264.
[, $exclusao, $banco] = pedirJson('cad', 'locacoes', 'comando/excluir', post: array('chave' => '9', 'confirmado' => 'S'), envio: true, permissoes: array(63), banco: $daEmpresa('3'));
exigir(($exclusao['ok'] ?? null) === false && str_contains((string) ($exclusao['geral'] ?? ''), 'excluir locação') && $banco->passos === array(), 'sem a 264 não exclui: ' . json_encode($exclusao));

// A aba Armazéns abre a outra tela.
exigir(array_column($lista['abas'] ?? array(), 'rota') === array('/fx/cad/armazens/'), 'a aba Armazéns leva a rota: ' . json_encode($lista['abas'] ?? null));
