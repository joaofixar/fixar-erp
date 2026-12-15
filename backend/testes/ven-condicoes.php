<?php

// Condições de pagamento (ven/condicoes): a lista das faixas e o texto que,
// ao gravar, vira uma condição por alternativa (docs/adr/0021).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;
use Fx\Prog\Ven\Condicoes\Faixa;
use Fx\Prog\Ven\Condicoes\Texto;

exigir(Texto::partir('15 - 21') === array(
    array('ordem' => 1, 'prazos' => '15'),
    array('ordem' => 2, 'prazos' => '21'),
), 'duas condicoes separadas por traco');
exigir(Texto::partir('30/45/60') === array(array('ordem' => 1, 'prazos' => '30/45/60')), 'os prazos de uma condicao ficam juntos');
exigir(Texto::partir('15-21') === null && Texto::partir('') === null, 'sem o separador, ou vazio, nao parte');

$html = Rota::atender(true, new BancoFalso(), permissoes: array(14), modulo: 'ven', tela: 'condicoes');
exigir(str_contains($html['corpo'], 'data-fx-tela="/fx/ven/condicoes/"'), 'a tela e do desktop novo');

[$status] = pedirJson('ven', 'condicoes', permissoes: array());
exigir($status === 403, 'sem a C029 14 nao le');

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '8')))
    ->quando('FROM fx_faixa_pagamento', array(array(
        'id' => '1', 'parcelas' => '15 - 21', 'Minimo' => '300,00', 'Maximo' => '500,00',
    )));
[$status, $lista] = pedirJson('ven', 'condicoes', '', 'pagina=1', permissoes: array(14), banco: $banco);
exigir($status === 200 && $lista['total'] === 8, 'a lista conta as faixas');
exigir(array_column($lista['colunas'], 'rotulo') === array('Id', 'Parcelas', 'Valor mínimo', 'Valor máximo'), 'a lista tem as colunas da faixa');
exigir($lista['linhas'][0]['celulas'] === array('1', '15 - 21', '300,00', '500,00'), 'a linha sai pronta: ' . json_encode($lista['linhas'][0] ?? null));
exigir(str_contains($banco->ultima('LIMIT'), 'ORDER BY valor_minimo'), 'a menor faixa vem primeiro');

// O menu sai de backend/menu/entradas.php (docs/adr/0024).
$menu = array_column(array_map(static fn ($e) => array($e['grupo'] . '|' . $e['nome'], $e), require dirname(__DIR__) . '/menu/entradas.php'), 1, 0);
$entrada = $menu['Configuração|Condições de pagamento'] ?? array();
exigir(($entrada['c029'] ?? null) === 14 && ($entrada['tela'] ?? '') === 'ven/condicoes', 'o item fica em Configuracao, na C029 14');

// Gravar parte o texto e repõe as condições da faixa.
$banco = (new BancoFalso())
    ->quando('SELECT parcelas', array(array('parcelas' => '30 - 45')));
[$status, $gravado] = pedirJson(
    'ven',
    'condicoes',
    'form',
    '',
    array('valor_minimo' => '900,00', 'valor_maximo' => '1.000,00', 'parcelas' => '30 - 45'),
    true,
    permissoes: array(14),
    banco: $banco,
);
exigir($status === 200 && ($gravado['ok'] ?? false) === true, 'a faixa grava: ' . json_encode($gravado));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'INSERT INTO fx_faixa_pagamento'), 'o insert e na faixa');
exigir(str_contains($passos, 'DELETE FROM fx_condicao_pagamento WHERE faixa_id = 1'), 'a gravacao apaga as condicoes anteriores');
exigir(str_contains($passos, "faixa_id, ordem, prazos) VALUES (1, 1, '30')") && str_contains($passos, "VALUES (1, 2, '45')"), 'cada alternativa vira uma condicao: ' . $passos);

// Faixa que cruza outra não grava.
$banco = (new BancoFalso())->quando('SELECT id FROM fx_faixa_pagamento', array(array('id' => '2')));
[$status, $recusa] = pedirJson(
    'ven',
    'condicoes',
    'form',
    '',
    array('valor_minimo' => '400,00', 'valor_maximo' => '600,00', 'parcelas' => '15'),
    true,
    permissoes: array(14),
    banco: $banco,
);
exigir($status === 200 && ($recusa['ok'] ?? true) === false && ($recusa['erros']['valor_minimo'] ?? '') !== '', 'faixa cruzada nao grava: ' . json_encode($recusa));
exigir($banco->passos === array(), 'faixa cruzada nao chega ao insert');

// Texto fora do formato, e máximo abaixo do mínimo.
$banco = new BancoFalso();
[$status, $recusa] = pedirJson(
    'ven',
    'condicoes',
    'form',
    '',
    array('valor_minimo' => '10,00', 'valor_maximo' => '20,00', 'parcelas' => '15-21'),
    true,
    permissoes: array(14),
    banco: $banco,
);
exigir(($recusa['erros']['parcelas'] ?? '') !== '', 'prazo que nao parte recusa o campo: ' . json_encode($recusa));

[$status, $recusa] = pedirJson(
    'ven',
    'condicoes',
    'form',
    '',
    array('valor_minimo' => '800,00', 'valor_maximo' => '100,00', 'parcelas' => '30'),
    true,
    permissoes: array(14),
    banco: new BancoFalso(),
);
exigir(($recusa['erros']['valor_maximo'] ?? '') !== '', 'maximo abaixo do minimo recusa o campo: ' . json_encode($recusa));

// A janela livre: a faixa com a lista de condições.
$banco = (new BancoFalso())
    ->quando('FROM fx_faixa_pagamento WHERE id = 4', array(array('id' => '4', 'valor_minimo' => '1201.00', 'valor_maximo' => '2000.00', 'parcelas' => '28 - 35')))
    ->quando('FROM fx_condicao_pagamento', array(array('prazos' => '28'), array('prazos' => '28/35/42')));
[$status, $faixa] = pedirJson('ven', 'condicoes', 'consulta/faixa', 'id=4', permissoes: array(14), banco: $banco);
exigir($status === 200 && $faixa === array('id' => '4', 'minimo' => '1.201,00', 'maximo' => '2.000,00', 'condicoes' => array('28', '28/35/42'), 'somenteLeitura' => false), 'a faixa abre com a lista de condicoes: ' . json_encode($faixa));

$banco = (new BancoFalso())->quando('SELECT id FROM fx_faixa_pagamento WHERE valor_minimo', array());
[$status, $gravado] = pedirJson('ven', 'condicoes', 'comando/gravar', post: array('chave' => '', 'minimo' => '900,00', 'maximo' => '1.000,00', 'condicoes' => "30\n30/45/60\n"), envio: true, permissoes: array(14), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($gravado['ok'] ?? false) === true, 'a faixa nova grava: ' . json_encode($gravado));
exigir(str_contains($passos, "INSERT INTO fx_faixa_pagamento (valor_minimo, valor_maximo, parcelas) VALUES (900.00, 1000.00, '30 - 30/45/60')"), 'o texto da faixa segue o formato de antes: ' . $passos);
exigir(str_contains($passos, 'SET @faixa = LAST_INSERT_ID()') && str_contains($passos, "VALUES (@faixa, 2, '30/45/60')"), 'as condicoes vao na faixa nova, na ordem: ' . $passos);

$banco = (new BancoFalso())
    ->quando('SELECT id FROM fx_faixa_pagamento WHERE valor_minimo', array())
    ->quando('SELECT id FROM fx_faixa_pagamento WHERE id = 4', array(array('id' => '4')));
[, $gravado] = pedirJson('ven', 'condicoes', 'comando/gravar', post: array('chave' => '4', 'minimo' => '1201', 'maximo' => '2000', 'condicoes' => "28\n35"), envio: true, permissoes: array(14), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($gravado['chave'] ?? '') === '4' && str_contains($passos, 'UPDATE fx_faixa_pagamento') && str_contains($passos, 'WHERE id = 4') && str_contains($passos, 'DELETE FROM fx_condicao_pagamento WHERE faixa_id = @faixa'), 'alterar repoe as condicoes: ' . $passos);

foreach (array("35/28" => Faixa::CONDICAO_INVALIDA, "28\n28" => Faixa::REPETIDA . '28.', "" => Faixa::SEM_CONDICAO, "28 dias" => Faixa::CONDICAO_INVALIDA) as $lista => $mensagem) {
    $banco = new BancoFalso();
    [, $recusa] = pedirJson('ven', 'condicoes', 'comando/gravar', post: array('chave' => '', 'minimo' => '1', 'maximo' => '2', 'condicoes' => (string) $lista), envio: true, permissoes: array(14), banco: $banco);
    exigir(($recusa['erros']['condicoes'] ?? '') === $mensagem && $banco->passos === array(), 'condicao recusada (' . $lista . '): ' . json_encode($recusa));
}
$banco = (new BancoFalso())->quando('SELECT id FROM fx_faixa_pagamento WHERE valor_minimo', array(array('id' => '2')));
[, $recusa] = pedirJson('ven', 'condicoes', 'comando/gravar', post: array('chave' => '', 'minimo' => '400', 'maximo' => '600', 'condicoes' => '15'), envio: true, permissoes: array(14), banco: $banco);
exigir(($recusa['erros']['minimo'] ?? '') === Faixa::CRUZA && $banco->passos === array(), 'a faixa que cruza outra nao grava na janela');

$banco = new BancoFalso();
[, $excluiu] = pedirJson('ven', 'condicoes', 'comando/excluir', post: array('chave' => '4'), envio: true, permissoes: array(14), banco: $banco);
exigir(($excluiu['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'DELETE FROM fx_faixa_pagamento WHERE id = 4'), 'excluir tira a faixa e as condicoes');
[$status] = pedirJson('ven', 'condicoes', 'comando/excluir', post: array('chave' => '4'), envio: true, permissoes: array(), banco: new BancoFalso());
exigir($status === 403, 'sem a C029 14 nao exclui');

// O vendedor de fato (C007_Flag_Vendedor V) consulta a faixa e não grava nem exclui.
$vendedor = static fn (string $flag = 'V'): BancoFalso => (new BancoFalso())
    ->quando('FROM C007', array(array('C007_Flag_Vendedor' => $flag)))
    ->quando('FROM fx_faixa_pagamento', array(array('id' => '4', 'valor_minimo' => '1', 'valor_maximo' => '2', 'parcelas' => '28')))
    ->quando('FROM fx_condicao_pagamento', array(array('prazos' => '28')));
[, $faixa] = pedirJson('ven', 'condicoes', 'consulta/faixa', 'id=4', permissoes: array(14), banco: $vendedor(), usuario: 7);
exigir(($faixa['somenteLeitura'] ?? null) === true, 'vendedor le a faixa so para consulta: ' . json_encode($faixa));
foreach (array('gravar' => array('chave' => '4', 'minimo' => '1', 'maximo' => '2', 'condicoes' => '28'), 'excluir' => array('chave' => '4')) as $comando => $post) {
    $banco = $vendedor();
    [, $recusa] = pedirJson('ven', 'condicoes', 'comando/' . $comando, post: $post, envio: true, permissoes: array(14), banco: $banco, usuario: 7);
    exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['geral'] ?? ''), 'vendedor') && $banco->passos === array(), 'vendedor nao ' . $comando . ': ' . json_encode($recusa));
}
$banco = $vendedor('S');
[, $faixa] = pedirJson('ven', 'condicoes', 'consulta/faixa', 'id=4', permissoes: array(14), banco: $banco, usuario: 7);
exigir(($faixa['somenteLeitura'] ?? null) === false, 'quem nao e vendedor de fato edita a faixa');

// Modelo F (ADR 0053): a SIMULAÇÃO de cada condição sobre o valor máximo da faixa.
$simulada = \Fx\Prog\Ven\Condicoes\Simulacao::tabela(array('30/60/90', '28'), '1.000,00', new DateTimeImmutable('2026-12-15'));
exigir($simulada['linhas'][0] === array('30/60/90', '3', '333,33 (última 333,34)', '14/01 · 13/02 · 15/03', '60 dias'), 'a simulacao em tres: ' . json_encode($simulada['linhas'][0]));
exigir($simulada['linhas'][1] === array('28', '1', '1.000,00', '12/01', '28 dias'), 'a simulacao a vista em 28: ' . json_encode($simulada['linhas'][1]));
exigir($simulada['titulo'] === 'Simulação · 1.000,00', 'o titulo leva o valor');

echo "ok\n";
