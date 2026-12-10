<?php

// A tela cad/portadorespagar (Portadores a Pagar, D031; aba de Configuração > Financeiro, legado
// cad021) responde em JSON e exclui.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'portadorespagar', permissoes: array());
exigir($status === 403, 'sem a C029 60 a tela recusa');

[$status, $lista] = pedirJson('cad', 'portadorespagar', permissoes: array(60));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D031_Portador'), 'a lista leva as colunas');
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Portador'), 'o filtro do legado');

[$status, $ficha] = pedirJson('cad', 'portadorespagar', 'form', permissoes: array(60));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D031_Portador', 'D031_Flag_Baixa_Automatica', 'D031_Flag_Credito_Antecipado'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'portadorespagar', 'form', post: array('D031_Portador' => 'CAIXA', 'D031_Flag_Baixa_Automatica' => 'S', 'D031_Flag_Credito_Antecipado' => '2'), envio: true, permissoes: array(60));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D031 '), 'a ficha grava na D031');

[$status, $exclusao] = pedirJson('cad', 'portadorespagar', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(60));
exigir($status === 200 && ($exclusao['ok'] ?? null) === false, 'a tela exclui: ' . json_encode($exclusao));
