<?php

// A bancada do C.R.M. antigo (crm001, permissão 104): abas, listas de orçamentos e pedidos
// e o documento novo. Ticket 01 de .scratch/crm. O menu C.R.M. continua no Hardness até o ticket 05.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;

[$status] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array());
exigir($status === 403, 'sem a C029 104 a bancada recusa: ' . $status);

$html = Rota::atender(true, new BancoFalso(), permissoes: array(104), modulo: 'crm', tela: 'crm');
exigir(str_contains($html['corpo'], 'data-fx-livre') && str_contains($html['corpo'], 'data-fx-tela="/fx/crm/crm/"'), 'com a 104 a bancada livre abre: ' . $html['corpo']);

[$status, $bancada] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array(104, 130, 131));
$ids = array_column($bancada['abas'] ?? array(), 'id');
exigir($status === 200 && $ids === array('orcamentos', 'pedidos'), 'com 130 e 131 as abas Orçamentos e Pedidos aparecem: ' . json_encode($bancada));

[$status, $bancada] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array(104, 131));
$ids = array_column($bancada['abas'] ?? array(), 'id');
exigir($status === 200 && $ids === array('pedidos'), 'sem a 130 a aba Orçamentos some: ' . json_encode($bancada));

[$status] = pedirJson('crm', 'orcamentos', '', 'pagina=1', permissoes: array(104));
exigir($status === 403, 'sem a 130 a rota da aba Orçamentos recusa: ' . $status);

[$status] = pedirJson('crm', 'pedidos', '', 'pagina=1', permissoes: array(104));
exigir($status === 403, 'sem a 131 a rota da aba Pedidos recusa: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T003', array(array(
        'T003_Id' => '40', 'T003_Data_Emissao' => '2026-12-04', 'D024_Nome_Fantasia' => 'ACME',
        'D006_Codigo_CFOP' => '5102', 'Total' => '1.500,50', 'TotalRT' => '0,00', 'Status' => 'Pendente',
        'Pedidos' => '', 'NF' => '', 'Contato' => '', 'Vendedor' => 'ANA', 'Supervisor' => 'CARLA',
    )));
[$status] = pedirJson('crm', 'orcamentos', '', 'pagina=1', permissoes: array(130), banco: $banco);
exigir($status === 403, 'sem a 104 a rota da aba Orçamentos recusa: ' . $status);
[$status, $lista] = pedirJson('crm', 'orcamentos', '', 'pagina=1', permissoes: array(104, 130), banco: $banco);
exigir($status === 200 && $lista['edicao'] === 'livre' && $lista['linhas'][0]['chave'] === '40', 'a aba Orçamentos reusa a lista nova: ' . json_encode($lista['linhas'][0] ?? null));
exigir($lista['incluir']['permitido'] === true, 'incluir abre o orçamento novo: ' . json_encode($lista['incluir'] ?? null));
exigir(array_column($lista['colunas'], 'rotulo') === array('Orçamento', 'Emissão', 'Nome fantasia', 'CFOP', 'Valor total', 'Total RT', 'Status', 'Pedidos', 'NF', 'Contato', 'Vendedor', 'Supervisor'), 'as colunas da lista de orçamentos');

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T005', array(array(
        'T005_Id' => '9', 'T005_Data_Emissao' => '2026-12-03', 'D024_Nome_Fantasia' => 'ACME',
        'Total' => '80,00', 'TotalRT' => '0,00', 'Estoque' => 'PE', 'NF' => '100', 'T005_Nome_Status' => 'Pendente', 'Vendedor' => 'BRUNO',
    )));
[$status, $lista] = pedirJson('crm', 'pedidos', '', 'pagina=1', permissoes: array(104, 131), banco: $banco);
exigir($status === 200 && $lista['edicao'] === 'livre' && $lista['linhas'][0]['chave'] === '9', 'a aba Pedidos reusa a lista nova: ' . json_encode($lista));
exigir(($lista['semIncluir'] ?? false) === true, 'pedido nasce do orçamento: sem Incluir');

$linhaT003 = array(
    'T003_Id' => '40', 'T003_Data_Emissao' => '2026-12-04', 'D024_Nome_Fantasia' => 'ACME',
    'Documento' => '33.000.167/0001-01', 'T003_Ordem_Compra' => 'OC-118', 'T003_Prazo_Entrega' => '10 DIAS',
    'T003_Observacao' => ' Entregar no galpao 2. ',
    'T003_Flag_Lista_Preco' => '1', 'T003_Forma_Pagamento' => 'Boleto', 'T003_Validade_Proposta' => '07/12/2026',
    'T003_Valor_Total_Produtos_Sem_Desconto' => '1580', 'T003_Valor_Desconto' => '79',
    'T003_Valor_Total_Produtos' => '1501', 'T003_Valor_Frete' => '0',
    'D006_Codigo_CFOP' => '5102', 'T003_Valor_Total' => '1501', 'T003_Flag_Status_Orcamento' => 'P',
    'T003_Liberou_Alcada_Observacao_Nao_Liberado' => '', 'Vendedor' => 'ANA',
);
$banco = (new BancoFalso())
    ->quando('FROM T003', array($linhaT003))
    ->quando('FROM T005', array())
    ->quando('FROM T004', array())
    ->quando('fx_condicao_pagamento', array())
    ->quando('FROM T089', array());
[$status, $documento] = pedirJson('crm', 'orcamentos', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(104, 130), banco: $banco);
exigir($status === 200 && ($documento['titulo'] ?? '') === 'Orçamento Nº 40', 'o clique abre o documento novo: ' . json_encode($documento['titulo'] ?? $documento));

[$status, $novo] = pedirJson('crm', 'orcamentos', 'consulta/novo', permissoes: array(104, 130), banco: new BancoFalso(), usuario: 7);
exigir($status === 200 && is_array($novo), 'incluir pede o documento novo: ' . json_encode($novo));

$banco = (new BancoFalso())->quando('FROM T005', array(array(
    'T005_Id' => '9', 'T005_T003_Id' => '40', 'T005_Nome_Status' => 'Pendente', 'T005_Data_Emissao' => '2026-12-04',
    'D024_Nome_Fantasia' => 'ACME', 'T005_Valor_Total' => '100',
)));
[$status, $documento] = pedirJson('crm', 'pedidos', 'consulta/documento', 'tipo=pedido&id=9', permissoes: array(104, 131), banco: $banco);
exigir($status === 200 && str_contains((string) ($documento['titulo'] ?? ''), '9'), 'o clique no pedido abre o documento novo: ' . json_encode($documento['titulo'] ?? $documento));

$doVendedor = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'V')));
$banco = $doVendedor();
pedirJson('crm', 'orcamentos', '', 'pagina=1', permissoes: array(104, 130), banco: $banco, usuario: 7);
exigir(str_contains($banco->ultima('FROM T003'), 'T003_D024_Id IN (SELECT D024_Id FROM D024 WHERE D024_C007_Vendedor_Interno = 7)'), 'a lista de orçamentos da bancada respeita a carteira: ' . $banco->ultima('FROM T003'));
$banco = $doVendedor();
pedirJson('crm', 'pedidos', '', 'pagina=1', permissoes: array(104, 131), banco: $banco, usuario: 7);
exigir(str_contains($banco->ultima('FROM T005'), 'T005_D024_Id IN (SELECT D024_Id FROM D024 WHERE D024_C007_Vendedor_Interno = 7)'), 'a lista de pedidos da bancada respeita a carteira: ' . $banco->ultima('FROM T005'));

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$crm = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'CRM'));
exigir(count($crm) === 1 && isset($crm[0]['legado']) && !isset($crm[0]['tela']) && ($crm[0]['c029'] ?? null) === 104 && empty($crm[0]['doVendedor']), 'o menu C.R.M. continua no Hardness e fora do vendedor de fato: ' . json_encode($crm));
$orc = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'VEN'));
$ped = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'PED'));
exigir(($orc[0]['tela'] ?? '') === 'ven/crm' && ($orc[0]['c029'] ?? null) === 14 && !empty($orc[0]['doVendedor']), 'Orçamentos continua no item próprio, permissão 14: ' . json_encode($orc));
exigir(($ped[0]['tela'] ?? '') === 'ven/pedidos' && ($ped[0]['c029'] ?? null) === 14 && !empty($ped[0]['doVendedor']), 'Pedidos continua no item próprio, permissão 14: ' . json_encode($ped));

echo "ok\n";
