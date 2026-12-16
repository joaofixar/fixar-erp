<?php

// O PDF do orçamento ou do pedido pelo link público (GET /fx/pdf/?d=..., ADR 0063). Sem sessão: vale a
// assinatura do link, por 30 dias. Abre no navegador (o cliente vê no celular sem baixar).

foreach (array('/backend/autoload.php', dirname(__DIR__) . '/autoload.php') as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}

use Fx\Dominio\Vendas\LinkDoPdf;
use Fx\Dominio\Vendas\Pdf;
use Fx\Framework\Banco\Configuracao;

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

$documento = LinkDoPdf::ler(LinkDoPdf::segredo(getenv()), (string) ($_GET['d'] ?? ''), time());
if ($documento === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Este link não existe ou já venceu. Peça um novo ao seu vendedor.';
    exit;
}
$configuracao = Configuracao::doAmbiente(getenv());
$banco = $configuracao?->conectar();
if ($banco === null) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Não foi possível abrir o documento agora. Tente de novo em instantes.';
    exit;
}
$pastaDados = dirname(__DIR__) . '/hardness3/dados_usuarios/' . $configuracao->nome;
$pdf = $documento['tipo'] === 'pedido'
    ? Pdf::pedido($banco, $documento['id'], $pastaDados)
    : Pdf::orcamento($banco, $documento['id'], $pastaDados);
if (is_string($pdf)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo $pdf;
    exit;
}
header('Content-Type: application/pdf');
header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($pdf['nome']));
echo $pdf['conteudo'];
