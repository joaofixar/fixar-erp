<?php

// Relatórios (rel/relatorios; prog/rel/menu/menu.php, C029 227): o catálogo por assunto com o critério
// de cada relatório, e um relatório por aba, só os que a pessoa pode ver.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Formulario\Busca;
use Fx\Framework\Rota\Ir;

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (array $permissoes): array {
    $banco = new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'relatorios', '', 'pagina=1', permissoes: $permissoes, banco: $banco);
    return array($status, array_slice(array_column($lista['abas'] ?? array(), 'rotulo'), 1), $banco->ultima(' Relatorios'), $lista);
};

[$status] = $pedir(array(164, 198));
exigir($status === 403, 'sem a C029 227 nao le');

// A permissão de cada relatório, as do menu.php:41-62, na ordem dos assuntos.
$todos = array(
    'Faturamento' => 164, 'Resumo do vendedor' => 177, 'Prazo médio' => 195, 'Analítico de vendas' => 195, 'Analítico de compras' => 226,
    'Inventário' => 153, 'Movimentação sintética' => 198, 'DRE' => 198, 'Fluxo de Caixa' => 149, 'Balancete' => 162, 'Inadimplência' => 162,
);
[$status, $abas, $sql, $lista] = $pedir(array(227, ...array_unique(array_values($todos))));
exigir($status === 200 && $abas === array_keys($todos), 'todos, na ordem: ' . $texto($abas));
exigir(array_column($lista['colunas'], 'rotulo') === array('Assunto', 'Relatório', 'O que conta'), 'as colunas: ' . $texto($lista['colunas']));
exigir(($lista['edicao'] ?? '') === 'nenhuma' && ($lista['semIncluir'] ?? false) === true, 'só leitura');

// Cada permissão mostra só os relatórios dela, na aba e no catálogo, e a rota recusa por conta própria.
foreach (array_unique($todos) as $permissao) {
    [, $abas, $sql] = $pedir(array(227, $permissao));
    exigir($abas === array_keys($todos, $permissao, true), "{$permissao}: as abas: " . $texto($abas));
    foreach ($todos as $nome => $dela) {
        exigir(str_contains($sql, "'{$nome}'") === ($dela === $permissao), "{$permissao}: {$nome} no catálogo: " . $sql);
    }
}
[$status, $abas, $sql] = $pedir(array(227));
exigir($status === 200 && $abas === array() && str_contains($sql, '1 = 0'), 'sem nenhum relatório a lista sai vazia: ' . $sql);
foreach (\Fx\Prog\Rel\Relatorios\Tela::CATALOGO as $nome => [, $rotulo, $criterio]) {
    exigir(Busca::tela('rel/' . $nome)?->permissao() === $todos[$rotulo] && $criterio !== '', $nome . ' tem tela, permissão e critério');
    [$status] = pedirJson('rel', $nome, '', 'pagina=1', permissoes: array(227));
    exigir($status === 403, $nome . ' recusa quem só tem a 227');
}

// O menu (docs/adr/0024): REL abre a tela nova, e o nome antigo continua valendo no Ir para.
$menu = require dirname(__DIR__) . '/menu/entradas.php';
$rel = array_column($menu, null, 'codigo')['REL'] ?? array();
exigir(($rel['tela'] ?? '') === 'rel/relatorios' && !isset($rel['legado']) && $rel['c029'] === 227, 'o menu abre a tela nova: ' . $texto($rel));
foreach (array('REL', 'RELATORIOS') as $codigo) {
    exigir((Ir::resolver($menu, $codigo, static fn () => null)['dados']['tela'] ?? '') === 'rel/relatorios', 'Ir para ' . $codigo);
}

echo "ok\n";
