<?php
// O Ir para da bancada (ADR 0048): o código abre a tela, o código e o número abrem o registro, o
// código que o perfil não vê não abre nada, e o texto que não é código vira candidatos.
namespace hardness;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/backend/autoload.php';
require_once dirname(__DIR__) . '/backend/publico/menu.php';

use Fx\Framework\Rota\Ir;

function exigir($ok, $mensagem)
{
    if (!$ok) {
        fwrite(STDERR, "FALHOU: {$mensagem}\n");
        exit(1);
    }
}

$fonte = array(
    array('grupo' => 'Cadastros', 'nome' => 'Clientes', 'codigo' => 'CLI', 'c029' => 1, 'doVendedor' => true, 'tela' => 'cad/clientes'),
    array('grupo' => 'Vendas', 'nome' => 'Orçamentos e pedidos', 'codigo' => 'VEN', 'sinonimos' => array('VEN001'), 'codigosDasAbas' => array('PED' => 'pedidos'), 'c029' => 14, 'doVendedor' => true, 'tela' => 'ven/crm', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Contas a Receber (nova)', 'codigo' => 'REC', 'sinonimos' => array('FIN001'), 'c029' => 35, 'tela' => 'fin/receber', 'cheia' => true),
    array('grupo' => 'Financeiro', 'nome' => 'Contas a Receber', 'codigo' => 'RCL', 'c029' => 35, 'legado' => "abrirJanela(event, 'fin001', '', menuId('fin001'), 'x');"),
    array('grupo' => 'Vendas', 'nome' => 'Notas Fiscais', 'codigo' => 'NFS', 'c029' => 16, 'legado' => "abrirJanela(event, 'ven003', '', menuId('ven003'), 'x');"),
    array('grupo' => 'Cadastros', 'nome' => '&nbsp;&nbsp;> Certificados', 'codigo' => 'CER', 'c029' => 7, 'tela' => 'cad/cad007'),
    array('grupo' => 'Cadastros', 'nome' => 'Produtos', 'codigo' => 'PRO', 'c029' => 5, 'tela' => 'cad/produtos'),
);

// O registro "existe" quando o número está nesta lista (o que a grade da tela mostraria).
$pedidos = array();
$achar = static function (string $tela, string $numero, string $aba) use (&$pedidos): ?string {
    $pedidos[] = array($tela, $numero, $aba);
    $existem = array('cad/clientes|' => array('56162'), 'ven/crm|' => array('174688'), 'ven/crm|pedidos' => array('595236'), 'fin/receber|' => array('A23363A' => '183559'));
    $daLista = $existem[$tela . '|' . $aba] ?? array();
    if (isset($daLista[$numero])) {
        return $daLista[$numero];
    }
    return in_array($numero, $daLista, true) ? $numero : null;
};

$tudo = array('permissoes' => array(1 => true, 5 => true, 7 => true, 14 => true, 16 => true, 35 => true), 'usuario' => 7);
$vistas = fxEntradasDoPerfil($fonte, $tudo);
exigir(count($vistas) === count($fonte), 'com todas as permissões o perfil vê tudo');

// O código sozinho abre a lista.
$r = Ir::resolver($vistas, 'cli', $achar);
exigir($r['status'] === 200 && $r['dados'] === array('codigo' => 'CLI', 'nome' => 'Clientes', 'grupo' => 'Cadastros', 'tela' => 'cad/clientes', 'cheia' => false), 'CLI abre Clientes, sem diferença de maiúsculas');
exigir($pedidos === array(), 'sem número não procura registro');

// Código e número abrem o registro.
$r = Ir::resolver($vistas, 'CLI 56162', $achar);
exigir($r['status'] === 200 && $r['dados']['chave'] === '56162', 'CLI 56162 abre o cliente');
$r = Ir::resolver($vistas, '  VEN   174688 ', $achar);
exigir($r['status'] === 200 && $r['dados']['tela'] === 'ven/crm' && $r['dados']['chave'] === '174688' && !isset($r['dados']['aba']), 'VEN 174688 abre o orçamento');
$r = Ir::resolver($vistas, 'PED 595236', $achar);
exigir($r['status'] === 200 && $r['dados']['aba'] === 'pedidos' && $r['dados']['chave'] === '595236' && $r['dados']['codigo'] === 'VEN', 'PED 595236 abre o pedido na aba pedidos');
exigir(end($pedidos) === array('ven/crm', '595236', 'pedidos'), 'a tela procura na aba do código');
$r = Ir::resolver($vistas, 'REC A23363A', $achar);
exigir($r['status'] === 200 && $r['dados']['chave'] === '183559', 'REC A23363A abre o título pela duplicata');

// O número que a lista não mostraria não abre.
$r = Ir::resolver($vistas, 'VEN 999', $achar);
exigir($r['status'] === 404 && $r['dados']['erro'] === 'VEN 999 não existe, ou não está entre os que você vê.', 'número fora da lista dá 404');
$r = Ir::resolver($vistas, 'PED 174688', $achar);
exigir($r['status'] === 404, 'o número do orçamento não abre como pedido');

// O sinônimo da tela nova vence o menuId da legada; o menuId vale para a legada que não tem substituta.
$r = Ir::resolver($vistas, 'fin001', $achar);
exigir($r['dados']['tela'] === 'fin/receber', 'FIN001 abre o Contas a Receber novo');
$r = Ir::resolver($vistas, 'VEN003', $achar);
exigir($r['dados']['codigo'] === 'NFS' && str_starts_with($r['dados']['acao'], 'abrirJanela('), 'VEN003 abre as Notas Fiscais do legado');
$r = Ir::resolver($vistas, 'NFS 101244', $achar);
exigir($r['status'] === 200 && $r['dados']['aviso'] === Ir::SEM_NUMERO, 'a legada abre e avisa que o número não vale');
$r = Ir::resolver($vistas, 'CER', $achar);
exigir($r['dados']['nome'] === 'Certificados', 'o nome sai sem o recuo da fonte');

// Sem permissão, o código não existe para o perfil.
$vendedor = fxEntradasDoPerfil($fonte, array('permissoes' => array(1 => true, 5 => true, 14 => true), 'usuario' => 236, 'vendedor' => 'V'));
$r = Ir::resolver($vendedor, 'REC A23363A', $achar);
exigir($r['status'] === 404 && $r['dados']['erro'] === 'Não há tela com o código REC.', 'sem a C029 35, REC não abre nada');
$r = Ir::resolver($vendedor, 'PRO', $achar);
exigir($r['status'] === 404, 'o vendedor de fato não abre Produtos pelo código');
$r = Ir::resolver($vendedor, 'FIN001', $achar);
exigir($r['status'] === 404, 'nem pelo sinônimo');
$r = Ir::resolver($vendedor, 'VEN 174688', $achar);
exigir($r['status'] === 200, 'o vendedor de fato abre o orçamento pelo código');
$com35 = fxEntradasDoPerfil($fonte, array('permissoes' => array(1 => true, 14 => true, 16 => true, 35 => true), 'usuario' => 236, 'vendedor' => 'V'));
exigir(array_column($com35, 'codigo') === array('CLI', 'VEN'), 'mesmo com outras C029, o vendedor de fato só vê Clientes e Orçamentos: ' . json_encode(array_column($com35, 'codigo')));

// O texto que não é código: candidatos pelo começo do código e pelo nome, sem acento.
$r = Ir::resolver($vistas, 'orcamentos', $achar);
exigir($r['status'] === 200 && $r['dados']['candidatos'] === array(array('codigo' => 'VEN', 'nome' => 'Orçamentos e pedidos', 'grupo' => 'Vendas')), 'orcamentos acha Orçamentos e pedidos');
$r = Ir::resolver($vistas, 'contas a', $achar);
exigir(array_column($r['dados']['candidatos'], 'codigo') === array('REC', 'RCL'), 'o nome com espaço acha as duas contas');
$r = Ir::resolver($vistas, 'zzz', $achar);
exigir($r['status'] === 404 && $r['dados']['erro'] === 'Não há tela com o código ZZZ.', 'nada achado dá 404');
$r = Ir::resolver($vistas, '   ', $achar);
exigir($r['status'] === 400, 'vazio pede o código');

// A rota existe no nginx.
$nginx = (string) file_get_contents(dirname(__DIR__) . '/infra/docker/php/nginx.conf');
exigir(str_contains($nginx, "location ~ ^/fx/ir/?$ {\n            rewrite ^ /fx/ir.php last;"), 'a rota /fx/ir está no nginx');

echo "O Ir para abre pelo código.\n";
