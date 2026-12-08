<?php

// A tela cad/agenda, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'agenda', permissoes: array());
exigir($status === 403, 'sem a C029 4 a tela recusa');

[$status, $lista] = pedirJson('cad', 'agenda', permissoes: array(4));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D117_Id', 'D117_Nome', 'D117_Telefone', 'D117_Email', 'D117_Endereco', 'D018_Estado', 'D020_Nome_Cidade', 'D117_Cep', 'D117_Observacao'), 'a lista leva as colunas');
exigir(($lista['pedeFiltro'] ?? '') !== '' && ($lista['linhas'] ?? null) === array(), 'a agenda pede o filtro antes de consultar');

[$status, $ficha] = pedirJson('cad', 'agenda', 'form', permissoes: array(4));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D117_Nome', 'D117_DDD_Telefone', 'D117_Telefone', 'D117_Email', 'D117_Cep', 'D117_Endereco', 'D117_D018_Id', 'D117_D020_Id', 'D117_Observacao'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'agenda', 'form', post: array('D117_Nome' => 'Ana', 'D117_DDD_Telefone' => '', 'D117_Telefone' => '', 'D117_Email' => '', 'D117_Cep' => '', 'D117_Endereco' => '', 'D117_D018_Id' => '', 'D117_D020_Id' => '', 'D117_Observacao' => ''), envio: true, permissoes: array(4));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D117 '), 'a ficha grava na D117');

[, $recusa, $banco] = pedirJson('cad', 'agenda', 'form', post: array('D117_Nome' => ''), envio: true, permissoes: array(4));
exigir(($recusa['erros']['D117_Nome'] ?? '') === 'Preencha o campo.' && ($banco->passos[0] ?? '') === '', 'nome vazio nao grava');
