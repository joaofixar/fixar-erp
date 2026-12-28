<?php

// Conferência Cega do menu Estoque (etc016, permissão 20): lê o pedido da empresa,
// soma o código sem mostrar a quantidade esperada, e só marca o que fecha.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__) . '/publico/menu.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

$com = array(20);

[$status] = pedirJson('est', 'conferenciacega', 'consulta/pedido', 'pedido=40', permissoes: array(14));
exigir($status === 403, 'sem a C029 20 a janela recusa');

$itens = array(
    array('T006_Id' => '6', 'D001_Codigo_Barras' => '789', 'T006_Quantidade' => '2', 'T006_Descricao_Produto' => 'Parafuso', 'D001_Codigo_Produto' => 'PAR', 'D083_Codigo_Barras' => '', 'D083A_Multiplicador' => ''),
    array('T006_Id' => '7', 'D001_Codigo_Barras' => '790', 'T006_Quantidade' => '1', 'T006_Descricao_Produto' => 'Porca', 'D001_Codigo_Produto' => 'POR', 'D083_Codigo_Barras' => '', 'D083A_Multiplicador' => ''),
);
$banco = (new BancoFalso($itens))->quando('fx_conferencia_produto', array());

[$status, $abriu, $b] = pedirJson('est', 'conferenciacega', 'consulta/pedido', 'pedido=40', permissoes: $com, banco: $banco);
exigir($status === 200 && ($abriu['ok'] ?? false) === true && !isset($abriu['esperada']) && !isset($abriu['itens']), 'abrir o pedido nao mostra a quantidade: ' . json_encode($abriu));
exigir(str_contains($b->ultima('fx_conferencia_itens'), "T005_C004_Id = '3'"), 'o pedido e da empresa: ' . $b->ultima('T005_C004_Id'));
[, $abriu] = pedirJson('est', 'conferenciacega', 'consulta/pedido', 'pedido=99', permissoes: $com, banco: new BancoFalso());
exigir(($abriu['ok'] ?? true) === false && ($abriu['geral'] ?? '') === 'ID não encontrado no sistema.', 'pedido de fora: ' . json_encode($abriu));

[, $leu, $b] = pedirJson('est', 'conferenciacega', 'consulta/ler', 'pedido=40&codigo=789', permissoes: $com, banco: $banco);
exigir(($leu['ok'] ?? false) === true && ($leu['quantidade'] ?? 0) === 1 && ($leu['descricao'] ?? '') === '789 - Parafuso' && !isset($leu['esperada']) && !str_contains(implode("\n", $b->passos), 'UPDATE'), 'a primeira leitura soma 1 e nao grava: ' . json_encode($leu));
[, $leu] = pedirJson('est', 'conferenciacega', 'consulta/ler', 'pedido=40&codigo=789&lidas=' . rawurlencode('{"789":1}'), permissoes: $com, banco: $banco);
exigir(($leu['quantidade'] ?? 0) === 2, 'a segunda leitura soma: ' . json_encode($leu));

$caixa = (new BancoFalso(array(array(
    'T006_Id' => '8', 'D001_Codigo_Barras' => '', 'T006_Quantidade' => '4', 'T006_Descricao_Produto' => 'Caixa', 'D001_Codigo_Produto' => 'CX', 'D083_Codigo_Barras' => '555', 'D083A_Multiplicador' => '555X4',
))))->quando('fx_conferencia_produto', array());
[, $leu] = pedirJson('est', 'conferenciacega', 'consulta/ler', 'pedido=40&codigo=555', permissoes: $com, banco: $caixa);
exigir(($leu['quantidade'] ?? 0) === 4, 'o multiplicador da caixa entra na soma: ' . json_encode($leu));

[, $leu] = pedirJson('est', 'conferenciacega', 'consulta/ler', 'pedido=40&codigo=789&lidas=' . rawurlencode('{"789":2}'), permissoes: $com, banco: $banco);
exigir(($leu['ok'] ?? true) === false && ($leu['geral'] ?? '') === 'Quantidade excedida para o item 789' && !isset($leu['quantidade']), 'passar da quantidade nao entra: ' . json_encode($leu));

$noPedido = (new BancoFalso($itens))->quando('fx_conferencia_produto', array(array('D001_Codigo_Produto' => 'XYZ', 'D001_Descricao_Produto' => 'Arruela')));
[, $leu] = pedirJson('est', 'conferenciacega', 'consulta/ler', 'pedido=40&codigo=999', permissoes: $com, banco: $noPedido);
exigir(($leu['geral'] ?? '') === 'Produto não encontrado no pedido: XYZ - Arruela ...' && !isset($leu['quantidade']), 'codigo de fora do pedido: ' . json_encode($leu));
$comZero = (new BancoFalso(array(array(
    'T006_Id' => '9', 'D001_Codigo_Barras' => '0789', 'T006_Quantidade' => '2', 'T006_Descricao_Produto' => 'Parafuso', 'D001_Codigo_Produto' => 'PAR', 'D083_Codigo_Barras' => '', 'D083A_Multiplicador' => '',
))))->quando('fx_conferencia_produto', array());
[, $leu] = pedirJson('est', 'conferenciacega', 'consulta/ler', 'pedido=40&codigo=789', permissoes: $com, banco: $comZero);
exigir(($leu['codigo'] ?? '') === '0789' && ($leu['quantidade'] ?? 0) === 1, 'o zero a esquerda e o mesmo codigo: ' . json_encode($leu));
[, $leu] = pedirJson('est', 'conferenciacega', 'consulta/ler', 'pedido=40&codigo=000', permissoes: $com, banco: $banco);
exigir(($leu['geral'] ?? '') === 'Código de barras não encontrado no sistema!' && !isset($leu['quantidade']), 'codigo inexistente: ' . json_encode($leu));

[, $fim, $b] = pedirJson('est', 'conferenciacega', 'comando/concluir', '', array('pedido' => '40', 'lidas' => '{"789":2}'), true, $com, $banco);
$passos = implode("\n", $b->passos);
exigir(($fim['ok'] ?? true) === false && str_contains((string) ($fim['geral'] ?? ''), 'Existe 1 item que não confere.') && str_contains($passos, "T006_Id = '6'") && str_contains($passos, "T006_Flag_Conf_Cega = 'S'") && !str_contains($passos, "T006_Id = '7'") && !isset($fim['abrir']), 'so o que fecha e marcado: ' . $passos . ' ' . json_encode($fim));
[, $fim, $b] = pedirJson('est', 'conferenciacega', 'comando/concluir', '', array('pedido' => '40', 'lidas' => '{"789":2,"790":1}'), true, $com, $banco);
$passos = implode("\n", $b->passos);
exigir(($fim['ok'] ?? false) === true && str_contains($passos, "T006_Id = '6'") && str_contains($passos, "T006_Id = '7'"), 'os dois fecham: ' . $passos);
// src/hardness3/prog/est/est002/grid_func-ajax.php:971-984: sem item em aberto, abre o faturamento do pedido.
exigir(($fim['abrir']['chave'] ?? '') === '40' && ($fim['abrir']['rota'] ?? '') === '/fx/est/expedicao/', 'concluir com tudo conferido abre o faturamento na Expedicao nova: ' . json_encode($fim));
$textoDoFim = json_encode($fim);
exigir(!str_contains((string) $textoDoFim, 'est002') && !str_contains((string) $textoDoFim, 'hardness') && !str_contains((string) $textoDoFim, '/est/'), 'o Hardness nao entra na resposta: ' . $textoDoFim);
// Expedição nova: C029 20 para abrir a tela (backend/prog/est/expedicao/Tela.php); a 17 é só o Gerar NF-e.
[$status, $semExp] = pedirJson('est', 'conferenciacega', 'comando/concluir', '', array('pedido' => '40', 'lidas' => '{"789":2,"790":1}'), true, array(17), $banco);
exigir($status === 403 && !isset($semExp['abrir']), 'sem a permissao da Expedicao o faturamento recusa: ' . $status . ' ' . json_encode($semExp));
[, $fimOutra] = pedirJson('est', 'conferenciacega', 'comando/concluir', '', array('pedido' => '40', 'lidas' => '{"789":2,"790":1}'), true, $com, new BancoFalso());
exigir(($fimOutra['ok'] ?? true) === false && ($fimOutra['geral'] ?? '') === 'ID não encontrado no sistema.' && !isset($fimOutra['abrir']), 'pedido de outra empresa recusa: ' . json_encode($fimOutra));
$seguida = (new BancoFalso(array(
    array('T006_Id' => '6', 'D001_Codigo_Barras' => '789', 'T006_Quantidade' => '2', 'T006_Descricao_Produto' => 'Parafuso', 'D001_Codigo_Produto' => 'PAR', 'D083_Codigo_Barras' => '', 'D083A_Multiplicador' => '', 'T006_Flag_Conf_Cega' => 'S'),
    array('T006_Id' => '7', 'D001_Codigo_Barras' => '790', 'T006_Quantidade' => '1', 'T006_Descricao_Produto' => 'Porca', 'D001_Codigo_Produto' => 'POR', 'D083_Codigo_Barras' => '', 'D083A_Multiplicador' => '', 'T006_Flag_Conf_Cega' => 'N'),
)))->quando('fx_conferencia_produto', array());
[, $fim, $b] = pedirJson('est', 'conferenciacega', 'comando/concluir', '', array('pedido' => '40', 'lidas' => '{"790":1}'), true, $com, $seguida);
$passos = implode("\n", $b->passos);
exigir(($fim['ok'] ?? false) === true && str_contains($passos, "T006_Id = '7'") && !str_contains($passos, "T006_Id = '6'"), 'o que ja foi conferido nao volta a aberto: ' . $passos . ' ' . json_encode($fim));
[, $fim, $b] = pedirJson('est', 'conferenciacega', 'comando/cancelar', '', array('pedido' => '40'), true, $com, new BancoFalso($itens));
exigir(($fim['ok'] ?? false) === true && !str_contains(implode("\n", $b->passos), 'UPDATE'), 'cancelar nao grava: ' . json_encode($b->passos));

$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$vistas = \hardness\fxEntradasDoPerfil($fonte, array('permissoes' => array(20 => true), 'usuario' => 7));
$cega = null;
foreach ($vistas as $entrada) {
    if (($entrada['grupo'] ?? '') === 'Estoque' && ($entrada['nome'] ?? '') === 'Conferência Cega') {
        $cega = $entrada;
    }
}
exigir(is_array($cega) && ($cega['tela'] ?? '') === 'est/conferenciacega' && ($cega['c029'] ?? null) === 20 && ($cega['codigo'] ?? '') === 'CCE' && !isset($cega['legado']), 'o menu abre a janela nova: ' . json_encode($cega));
$sem = array();
foreach (\hardness\fxEntradasDoPerfil($fonte, array('permissoes' => array(14 => true), 'usuario' => 7)) as $entrada) {
    $sem[] = $entrada['grupo'] . '|' . $entrada['nome'];
}
exigir(!in_array('Estoque|Conferência Cega', $sem, true), 'sem a permissao o menu nao mostra');
$achar = static fn (): ?string => null;
foreach (array('CCE', 'CONFCEGA') as $codigo) {
    $foi = Ir::resolver($vistas, $codigo, $achar);
    exigir(($foi['dados']['tela'] ?? '') === 'est/conferenciacega', 'o Ir para ' . $codigo . ' abre a conferencia: ' . json_encode($foi['dados'] ?? null));
}

echo "ok\n";
