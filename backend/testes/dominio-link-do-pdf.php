<?php

// O link público do PDF do orçamento/pedido (backend/dominio/Vendas/LinkDoPdf, ADR 0063): assinado,
// vale 30 dias, recusa adulterado, vencido e segredo vazio.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Vendas\LinkDoPdf;

exigir(LinkDoPdf::segredo(array('FX_LINK_SEGREDO' => ' abc ')) === 'abc', 'FX_LINK_SEGREDO vale primeiro');
exigir(LinkDoPdf::segredo(array('FX_DB_SENHA' => 'x')) === hash('sha256', 'fx-link-do-pdf|x'), 'sem FX_LINK_SEGREDO deriva da senha do banco');
exigir(LinkDoPdf::segredo(array()) === '', 'sem nada, sem segredo');

$agora = 1_800_000_000;
$caminho = LinkDoPdf::caminho('s', 'orcamento', 174692, $agora);
exigir(str_starts_with($caminho, '/fx/pdf/?d=o174692-' . ($agora + 30 * 86400) . '-'), 'caminho: ' . $caminho);
$d = substr($caminho, strlen('/fx/pdf/?d='));

exigir(LinkDoPdf::ler('s', $d, $agora) === array('tipo' => 'orcamento', 'id' => 174692), 'lê o orçamento');
exigir(LinkDoPdf::ler('s', $d, $agora + 30 * 86400) !== null, 'vale até o último segundo');
exigir(LinkDoPdf::ler('s', $d, $agora + 30 * 86400 + 1) === null, 'vencido não abre');
exigir(LinkDoPdf::ler('outro', $d, $agora) === null, 'outro segredo não abre');
exigir(LinkDoPdf::ler('', $d, $agora) === null, 'segredo vazio não abre');
exigir(LinkDoPdf::ler('s', str_replace('o174692', 'o174693', $d), $agora) === null, 'trocar o número quebra a assinatura');
exigir(LinkDoPdf::ler('s', str_replace('o174692', 'p174692', $d), $agora) === null, 'trocar o tipo quebra a assinatura');
exigir(LinkDoPdf::ler('s', 'lixo', $agora) === null, 'formato inválido');

$pedido = substr(LinkDoPdf::caminho('s', 'pedido', 595238, $agora), strlen('/fx/pdf/?d='));
exigir(LinkDoPdf::ler('s', $pedido, $agora) === array('tipo' => 'pedido', 'id' => 595238), 'lê o pedido');

echo "ok\n";
