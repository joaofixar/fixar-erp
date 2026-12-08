<?php

// Condições de pagamento (ven/condicoes): a lista das faixas e o texto que,
// ao gravar, vira uma condição por alternativa (docs/adr/0021).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;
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

echo "ok\n";
