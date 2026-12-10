<?php

// A tela cad/instituicoes (Bancos, D062; aba Banco de Configuração > Financeiro, legado cad014)
// responde em JSON, exige o número do banco sem repetir (src/hardness3/configuracoes/D062.php:5-10)
// e exclui.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'instituicoes', permissoes: array());
exigir($status === 403, 'sem a C029 168 a tela recusa');

[$status, $lista] = pedirJson('cad', 'instituicoes', permissoes: array(168));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D062_Nome_Banco', 'D062_Numero_Banco'), 'a lista leva as colunas');
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Banco', 'Número do Banco'), 'os filtros do legado: ' . json_encode($lista['filtros'] ?? null));

[$status, $ficha] = pedirJson('cad', 'instituicoes', 'form', permissoes: array(168));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D062_Nome_Banco', 'D062_Numero_Banco'), 'a ficha leva os campos');

$grava = static fn (string $numero, BancoFalso $banco, string $acao = 'form'): array
    => pedirJson('cad', 'instituicoes', $acao, post: array('D062_Nome_Banco' => 'Banco do Brasil', 'D062_Numero_Banco' => $numero), envio: true, permissoes: array(168), banco: $banco);

[$status, , $banco] = $grava('001', new BancoFalso());
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D062 ') && str_contains($banco->passos[0], "'001'"), 'a ficha grava na D062');

[, $recusa, $banco] = $grava('', new BancoFalso());
exigir(($recusa['ok'] ?? null) === false && array_keys($recusa['erros'] ?? array()) === array('D062_Numero_Banco') && $banco->passos === array(), 'sem número não grava: ' . json_encode($recusa));

[, $recusa, $banco] = $grava('001', (new BancoFalso())->quando('WHERE D062_Numero_Banco', array(array('D062_Id' => '4'))));
exigir(($recusa['ok'] ?? null) === false && str_contains($recusa['erros']['D062_Numero_Banco'] ?? '', '001') && $banco->passos === array(), 'número repetido não grava: ' . json_encode($recusa));

[$status, $exclusao] = pedirJson('cad', 'instituicoes', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(168));
exigir($status === 200 && ($exclusao['ok'] ?? null) === false, 'a tela exclui: ' . json_encode($exclusao));
