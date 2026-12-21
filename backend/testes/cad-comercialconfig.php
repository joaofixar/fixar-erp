<?php

// Configuração > Comercial (crm001TabConfiguracoesComerciais): a lista própria é a dos Canais
// Prospecção Cliente (D201); cada outra aba é a tela do cadastro e some sem a C029 dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$rotulos = static fn (array $lista): array => array_column($lista['abas'] ?? array(), 'rotulo');

// Os canais não pedem C029, como no legado; as outras abas seguem a C029 de cada tela (tab.php:580-612).
[$status, $lista] = pedirJson('cad', 'comercialconfig', permissoes: array());
exigir($status === 200 && $rotulos($lista) === array('Canais Prospecção Cliente'), 'sem C029 só os canais: ' . json_encode($rotulos($lista)));
exigir(array_column($lista['colunas'], 'id') === array('D201_Id', 'D201_Descricao'), 'a lista dos canais, com a chave do sistema escondida');
[, $lista] = pedirJson('cad', 'comercialconfig', permissoes: array(92));
exigir($rotulos($lista) === array('Canais Prospecção Cliente', 'Tipos de Transporte'), 'cada aba some sem a C029 dela: ' . json_encode($rotulos($lista)));
[, $lista] = pedirJson('cad', 'comercialconfig', permissoes: array(71, 92, 194, 197, 204, 216));
exigir($rotulos($lista) === array('Canais Prospecção Cliente', 'Motivos Cancelamento', 'Tipos de Transporte', 'Moedas', 'Variáveis IPV', 'Tipo agenda', 'Status RMA', 'Tipo RMA'), 'todas as abas, sem Pedidos Periódicos, Usuários B2B e Status Ordem Compra: ' . json_encode($rotulos($lista)));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/motivoscancelamento/', '/fx/cad/tipostransporte/', '/fx/cad/moedas/', '/fx/cad/variaveisipv/', '/fx/cad/tiposagenda/', '/fx/cad/statusrma/', '/fx/cad/tiposrma/'), 'cada aba leva a rota da sua tela');

// Sem nenhuma C029 do menu a rota abre, mas não grava nem exclui.
[, $r, $banco] = pedirJson('cad', 'comercialconfig', 'form', post: array('D201_Descricao' => 'INDICAÇÃO'), envio: true, permissoes: array());
exigir($banco->passos === array(), 'sem C029 do menu o canal não grava: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'comercialconfig', 'comando/excluir', post: array('chave' => '3', 'confirmado' => 'S'), envio: true, permissoes: array(), banco: new BancoFalso(array(array('D201_Id' => '3'))));
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'sem C029 do menu o canal não se exclui: ' . json_encode($r));

// A 216 (Status RMA e Tipo RMA) também abre e grava, como as outras do menu.
[, $lista] = pedirJson('cad', 'comercialconfig', permissoes: array(216));
exigir($rotulos($lista) === array('Canais Prospecção Cliente', 'Status RMA', 'Tipo RMA'), 'com a 216 as abas de RMA: ' . json_encode($rotulos($lista)));

// O canal com chave do sistema (MCP_IA) não se exclui.
$doSistema = (new BancoFalso())->quando('D201_Chave_Sistema AS chave', array(array('chave' => 'MCP_IA')))->quando('FROM D201', array(array('D201_Id' => '5', 'D201_Descricao' => 'IA', 'D201_Chave_Sistema' => 'MCP_IA')));
[, $r, $banco] = pedirJson('cad', 'comercialconfig', 'comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: array(71), banco: $doSistema);
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'canal do sistema não se exclui: ' . json_encode($r));

[$status, , $banco] = pedirJson('cad', 'comercialconfig', 'form', post: array('D201_Descricao' => 'INDICAÇÃO'), envio: true, permissoes: array(204));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D201 '), 'o canal grava na D201: ' . json_encode($banco->passos));

// Excluir um canal em uso é recusado (Servico\Exclusao, como o restricaoExcluir do legado).
$emUso = (new BancoFalso())->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'D024', 'COLUMN_NAME' => 'D024_D201_Id', 'TABLE_COMMENT' => '')))->quando('SELECT * FROM ', array(array('existe' => '1')))->quando('SELECT 1 FROM ', array(array('1' => '1')));
[, $r, $banco] = pedirJson('cad', 'comercialconfig', 'comando/excluir', post: array('chave' => '3', 'confirmado' => 'S'), envio: true, permissoes: array(92), banco: $emUso);
exigir(($r['ok'] ?? null) !== true && !str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'encontrad') && !in_array('DELETE FROM D201 WHERE D201_Id = 3', $banco->passos, true), 'canal em uso não se exclui: ' . json_encode($r));

echo "ok\n";
