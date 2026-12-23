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
exigir($status === 200 && $ids === array('orcamentos', 'pedidos', 'resumo', 'precos'), 'com 130 e 131 as abas Orçamentos e Pedidos aparecem: ' . json_encode($bancada));

[$status, $bancada] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array(104, 131));
$ids = array_column($bancada['abas'] ?? array(), 'id');
exigir($status === 200 && $ids === array('pedidos', 'resumo', 'precos'), 'sem a 130 a aba Orçamentos some: ' . json_encode($bancada));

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

[$status, $bancada] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array(104, 121));
$ids = array_column($bancada['abas'] ?? array(), 'id');
exigir($status === 200 && $ids === array('clientes', 'resumo'), 'com a 121 a aba Clientes aparece: ' . json_encode($bancada));

[$status, $bancada] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array(104, 121, 130, 131));
$ids = array_column($bancada['abas'] ?? array(), 'id');
exigir($status === 200 && $ids === array('orcamentos', 'pedidos', 'clientes', 'resumo', 'precos'), 'a ordem das abas segue o Hardness: ' . json_encode($bancada));

[$status] = pedirJson('crm', 'clientes', '', 'pagina=1', permissoes: array(104));
exigir($status === 403, 'sem a 121 a rota da aba Clientes recusa: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM D024', array(array(
        'D024_Id' => '55', 'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Nome_Fantasia' => 'ACME',
        'documento' => '33.000.167/0001-01', 'D020_Nome_Cidade' => 'CURITIBA', 'D018_UF' => 'PR',
    )));
[$status, $lista] = pedirJson('crm', 'clientes', '', 'pagina=1', permissoes: array(104, 121), banco: $banco);
exigir($status === 200 && $lista['linhas'][0]['chave'] === '55', 'a aba Clientes reusa a lista nova: ' . json_encode($lista['linhas'][0] ?? null));
exigir(str_contains($banco->ultima('FROM D024'), "D024_Flag_Ativo='S'"), 'a lista principal e a de ativos: ' . $banco->ultima('FROM D024'));

$banco = $doVendedor();
pedirJson('crm', 'clientes', '', 'pagina=1', permissoes: array(104, 121), banco: $banco, usuario: 7);
exigir(str_contains($banco->ultima('FROM D024'), 'D024_C007_Vendedor_Interno = 7'), 'a lista de clientes da bancada respeita a carteira: ' . $banco->ultima('FROM D024'));

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM D024', array(array(
        'D024_Id' => '56', 'D024_Nome_Empresa' => 'INATIVA LTDA', 'D024_Nome_Fantasia' => 'INATIVA',
        'documento' => '', 'D020_Nome_Cidade' => 'CURITIBA', 'D018_UF' => 'PR',
    )));
[$status, $lista] = pedirJson('crm', 'clientes', 'lista/inativos', 'pagina=1', permissoes: array(104, 121), banco: $banco);
exigir($status === 200 && $lista['linhas'][0]['chave'] === '56', 'a aba Inativos lista os inativos: ' . json_encode($lista));
exigir(str_contains($banco->ultima('FROM D024'), "D024_Flag_Ativo='N'"), 'inativos filtra Flag_Ativo N: ' . $banco->ultima('FROM D024'));

$cliente = array(
    'D024_Id' => '55', 'D024_C004_Id' => '3', 'D024_Flag_Ativo' => 'S', 'D024_Flag_Cliente' => 'S',
    'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Nome_Fantasia' => 'ACME', 'D024_C007_Vendedor_Interno' => '7',
    'D024_Endereco' => 'RUA A', 'D024_Numero' => '10', 'D024_Bairro' => 'CENTRO', 'D024_Cnpj' => '33.000.167/0001-01',
    'D024_Cpf' => '', 'D024_Inscricao_Estadual' => '123', 'D024_E_Mail' => 'a@acme.test', 'D024_DDD_Telefone_1' => '41',
    'D024_Telefone_1' => '33333333', 'D024_Nome_Contato' => 'JOAO', 'D024_Observacao_Comercial' => 'entrega cedo',
    'D024_Observacao_Financeiro' => 'boleto', 'D024_Valor_Limite' => '1000.00', 'D024_Data_Cadastro' => '2020-01-01',
    'D020_Nome_Cidade' => 'CURITIBA', 'D018_UF' => 'PR', 'C007_Primeiro_Nome' => 'ANA',
);
$banco = (new BancoFalso())
    ->quando('FROM D024 WHERE D024_Id', array($cliente))
    ->quando('FROM T194', array())
    ->quando('FROM D024 LEFT JOIN', array($cliente))
    ->quando('FROM T007', array(array('T007_Data_Emissao' => '2026-11-01')))
    ->quando('FROM T002', array(array('dias' => '12', 'aberto' => '80.00')));
[, $abriu, $b] = pedirJson('crm', 'crm', 'comando/abrir', post: array('cliente' => '55'), envio: true, permissoes: array(104, 121), banco: $banco, usuario: 7);
exigir(($abriu['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'INSERT INTO T194'), 'abrir o cliente grava a aba recente: ' . json_encode($abriu) . ' ' . implode("\n", $b->passos));
exigir(($abriu['painel']['cadastro']['razao'] ?? '') === 'ACME LTDA' && ($abriu['painel']['observacoes']['comercial'] ?? '') === 'entrega cedo', 'o painel traz cadastro e observacoes: ' . json_encode($abriu['painel'] ?? null));
[$status, $painel] = pedirJson('crm', 'crm', 'consulta/painel', 'cliente=55', permissoes: array(104, 121), banco: $banco);
exigir($status === 200 && ($painel['cadastro']['razao'] ?? '') === 'ACME LTDA' && ($painel['cadastro']['endereco'] ?? '') === 'RUA A 10' && ($painel['financeiro']['aberto'] ?? '') === '80.00', 'consulta/painel devolve cadastro e financeiro: ' . json_encode($painel));
[$status] = pedirJson('crm', 'crm', 'consulta/painel', 'cliente=55', permissoes: array(104), banco: $banco);
exigir($status === 404, 'sem a 121 o painel recusa: ' . $status);

$banco = (new BancoFalso())
    ->quando('FROM D024 WHERE D024_Id', array($cliente))
    ->quando('FROM T194', array(array('T194_Id' => '9', 'T194_Status' => 'F', 'T194_D024_Id' => '55')))
    ->quando('FROM D024 LEFT JOIN', array($cliente))
    ->quando('FROM T007', array())
    ->quando('FROM T002', array());
[, $abriu, $b] = pedirJson('crm', 'crm', 'comando/abrir', post: array('cliente' => '55'), envio: true, permissoes: array(104, 121), banco: $banco, usuario: 7);
exigir(($abriu['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T194_Status = 'A'") && !str_contains(implode("\n", $b->passos), 'INSERT INTO T194'), 'reabrir reativa a aba: ' . implode("\n", $b->passos));

$sete = array();
for ($i = 1; $i <= 7; $i++) {
    $sete[] = array('T194_Id' => (string) $i, 'T194_Status' => 'A', 'T194_D024_Id' => (string) (100 + $i));
}
$banco = (new BancoFalso())
    ->quando('FROM D024 WHERE D024_Id', array($cliente))
    ->quando('T194_D024_Id =', array())
    ->quando('FROM T194', $sete)
    ->quando('FROM D024 LEFT JOIN', array($cliente))
    ->quando('FROM T007', array())
    ->quando('FROM T002', array());
[, $abriu, $b] = pedirJson('crm', 'crm', 'comando/abrir', post: array('cliente' => '55'), envio: true, permissoes: array(104, 121), banco: $banco, usuario: 7);
exigir(($abriu['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T194_Id = '1'") && str_contains(implode("\n", $b->passos), 'INSERT INTO T194'), 'passar do teto tira a aba mais antiga: ' . implode("\n", $b->passos));

$banco = (new BancoFalso())->quando('FROM T194', array());
[, $fechou, $b] = pedirJson('crm', 'crm', 'comando/fechar', post: array('cliente' => '55'), envio: true, permissoes: array(104, 121), banco: $banco, usuario: 7);
exigir(($fechou['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T194_Status = 'F'"), 'fechar encerra a aba: ' . implode("\n", $b->passos));

$outra = $cliente;
$outra['D024_C004_Id'] = '9';
$banco = (new BancoFalso())->quando('FROM D024 WHERE D024_Id', array($outra));
[, $abriu] = pedirJson('crm', 'crm', 'comando/abrir', post: array('cliente' => '55'), envio: true, permissoes: array(104, 121), banco: $banco, usuario: 7);
exigir(($abriu['ok'] ?? true) === false && str_contains((string) ($abriu['geral'] ?? ''), 'empresa'), 'cliente de outra empresa e recusado: ' . json_encode($abriu));
[$status] = pedirJson('crm', 'crm', 'consulta/painel', 'cliente=55', permissoes: array(104, 121), banco: $banco);
exigir($status === 404, 'o painel de cliente de outra empresa recusa: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T003', array(array(
        'T003_Id' => '40', 'T003_Data_Emissao' => '2026-12-04', 'D024_Nome_Fantasia' => 'ACME',
        'D006_Codigo_CFOP' => '5102', 'Total' => '1.500,50', 'TotalRT' => '0,00', 'Status' => 'Pendente',
        'Pedidos' => '', 'NF' => '', 'Contato' => '', 'Vendedor' => 'ANA', 'Supervisor' => 'CARLA',
    )));
pedirJson('crm', 'orcamentos', '', 'pagina=1&T003_D024_Id=55', permissoes: array(104, 130), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'T003_D024_Id = 55'), 'a lista de orcamentos do painel filtra o cliente: ' . $banco->ultima('LIMIT'));

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T005', array(array(
        'T005_Id' => '9', 'T005_Data_Emissao' => '2026-12-03', 'D024_Nome_Fantasia' => 'ACME',
        'Total' => '80,00', 'TotalRT' => '0,00', 'Estoque' => 'PE', 'NF' => '100', 'T005_Nome_Status' => 'Pendente', 'Vendedor' => 'BRUNO',
    )));
pedirJson('crm', 'pedidos', '', 'pagina=1&T005_D024_Id=55', permissoes: array(104, 131), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'T005_D024_Id = 55'), 'a lista de pedidos do painel filtra o cliente: ' . $banco->ultima('LIMIT'));

[$status, $bancada] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array(104, 128));
$ids = array_column($bancada['abas'] ?? array(), 'id');
exigir($status === 200 && in_array('catalogo', $ids, true), 'com a 128 a aba Catalogo aparece: ' . json_encode($bancada));

[$status] = pedirJson('crm', 'catalogo', '', 'pagina=1', permissoes: array(104));
exigir($status === 403, 'sem a 128 a rota do Catalogo recusa: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM D001', array(array(
        'D009_Id' => '15', 'D001_Codigo_Produto' => 'M8', 'D001_Descricao_Produto' => 'Parafuso',
        'D009_Quantidade_Estoque_Liquido' => '120', 'D009_Preco_1' => '10.00',
    )));
[$status, $lista] = pedirJson('crm', 'catalogo', '', 'pagina=1', permissoes: array(104, 128), banco: $banco);
exigir($status === 200 && ($lista['linhas'][0]['chave'] ?? '') === '15', 'o Catalogo lista produtos: ' . json_encode($lista['linhas'][0] ?? $lista));
[, $lista] = pedirJson('crm', 'catalogo', '', 'pagina=1', permissoes: array(104, 128, 130, 1), banco: $banco);
$gerar = $lista['comandos'][0] ?? array();
$campoCliente = $gerar['campos'][0] ?? array();
exigir(($gerar['nome'] ?? '') === 'gerar' && ($campoCliente['tipo'] ?? '') === 'busca' && ($campoCliente['busca']['rota'] ?? '') === '/fx/cad/clientes/', 'gerar orcamento pede o cliente pela busca: ' . json_encode($gerar));

[, $recusa] = pedirJson('crm', 'catalogo', 'comando/gerar', post: array('cliente' => '8'), envio: true, permissoes: array(104, 128, 130), banco: new BancoFalso(), usuario: 7);
exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['geral'] ?? ''), 'Marque'), 'gerar orcamento sem produto marcado e recusado: ' . json_encode($recusa));

$clientePronto = array(array(
    'D024_Id' => '8', 'D024_Nome_Fantasia' => 'ACME', 'D024_Nome_Empresa' => 'ACME LTDA',
    'D024_Flag_Lista_Preco' => '1', 'D024_Flag_Contribuinte' => '1', 'D024_C004_Id' => '3',
    'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S', 'Documento' => '33.000.167/0001-01',
));
$banco = (new BancoFalso(array(), '41'))
    ->quando('FROM D024', $clientePronto)
    ->quando('FROM D006', array(array('D006_Id' => '5')))
    ->quando('FROM T005', array())
    ->quando('retornaCFOP', array(array('D006_Id' => '5', 'D006_Codigo_CFOP' => '5102')))
    ->quando('FROM D009', array(array(
        'D009_Id' => '15', 'D009_C004_Id' => '3', 'D001_Codigo_Produto' => 'M8',
        'D001_Descricao_Produto' => 'Parafuso', 'D037_Id' => '3', 'D037_Unidade' => 'UN',
        'D001_D005_Id' => '9', 'D001_Flag_Origem_Produto' => '0', 'D009_Quantidade_Estoque_Liquido' => '120.00',
        'D009_Preco_1' => '10.00',
    )))
    ->quando('FROM T003', array(array(
        'T003_Id' => '41', 'T003_C004_Id' => '3', 'T003_D024_Id' => '8', 'T003_Data_Emissao' => '2026-12-23',
        'T003_Valor_Frete' => '0', 'T003_D006_Id' => '5',
    )))
    ->quando('FROM T004', array());
[, $gerou, $b] = pedirJson('crm', 'catalogo', 'comando/gerar', post: array('chaves' => array('15'), 'cliente' => '8'), envio: true, permissoes: array(104, 128, 130), banco: $banco, usuario: 7);
$passos = implode("\n", $b->passos);
exigir(($gerou['ok'] ?? false) === true && ($gerou['chave'] ?? '') === '41' && str_contains($passos, 'INSERT INTO T003') && str_contains($passos, 'INSERT INTO T004') && str_contains($passos, 'T004_D009_Id') && str_contains($passos, ', 15,'), 'gerar com marcados cria o orcamento com o produto 15: ' . json_encode($gerou) . ' ' . $passos);
exigir(($gerou['abrir']['chave'] ?? '') === '41' && ($gerou['abrir']['rota'] ?? '') === '/fx/crm/orcamentos/', 'gerar abre o documento novo do orcamento: ' . json_encode($gerou['abrir'] ?? null));

$bancoResumo = (new BancoFalso())
    ->quando('FROM T005', array(array('quantidade' => '2', 'valor' => '80.00', 'pedidos' => '2', 'totalProdutos' => '80.00', 'D024_Id' => '8', 'D024_Nome_Empresa' => 'ACME')))
    ->quando('FROM D024', array(array('quantidade' => '4')))
    ->quando('FROM T007', array(array('T007_Data_Emissao' => '2026-12-04', 'quantidade' => '1', 'valor' => '50.00')))
    ->quando('FROM T003', array(array('quantidade' => '3', 'valor' => '90.00', 'D047_Descricao_Motivo' => 'Preco')))
    ->quando('FROM R001', array(array(
        'R001_Data' => '2026-12-22', 'R001_Clientes_Nr' => '10', 'R001_Orcamentos_Nr' => '3',
        'R001_Orcamentos_Valor_Total' => '150.00', 'R001_Pedidos_Nr' => '1', 'R001_Pedidos_Valor_Total' => '80.00',
        'R001_Faturados_Nr' => '2', 'R001_Faturados_Valor_Total' => '50.00',
    )));
[$status, $resumo] = pedirJson('crm', 'crm', 'consulta/resumo', permissoes: array(104), banco: $bancoResumo);
exigir($status === 200 && ($resumo['amplo'] ?? true) === false && isset($resumo['pedidos']['ativos']) && isset($resumo['pedidos']['pendentes']) && isset($resumo['pedidos']['aprovados']) && isset($resumo['clientes']['ativos']) && isset($resumo['clientes']['inativos']) && isset($resumo['mes']['orcamentos']) && isset($resumo['mes']['vendas']) && isset($resumo['cancelados']) && isset($resumo['ativosPorCliente']), 'o resumo R1 traz status, clientes, mes e pedidos por cliente: ' . json_encode($resumo));
exigir(!isset($resumo['diario']), 'sem a 200 e sem alcada 4 o R2 nao entra: ' . json_encode($resumo));
[$status, $resumo] = pedirJson('crm', 'crm', 'consulta/resumo', permissoes: array(104, 200), banco: $bancoResumo);
exigir($status === 200 && ($resumo['amplo'] ?? false) === true && ($resumo['diario'][0]['data'] ?? '') === '2026-12-22' && ($resumo['diario'][0]['orcamentos']['quantidade'] ?? '') === '3', 'com a 200 o resumo amplo traz o R2: ' . json_encode($resumo));
[$status, $resumo] = pedirJson('crm', 'crm', 'consulta/resumo', permissoes: array(104), hardness: array('nivelAlcada' => 4), banco: $bancoResumo);
exigir($status === 200 && ($resumo['amplo'] ?? false) === true && isset($resumo['diario']), 'com alcada 4 o resumo amplo aparece: ' . json_encode($resumo));

[$status, $bancada] = pedirJson('crm', 'crm', 'consulta/bancada', permissoes: array(104));
$ids = array_column($bancada['abas'] ?? array(), 'id');
exigir($status === 200 && $ids === array('resumo') && !in_array('precos', $ids, true), 'sem 130, 131 e 200 a Tabela Preco some: ' . json_encode($bancada));

[$status] = pedirJson('crm', 'precos', '', 'pagina=1', permissoes: array(104));
exigir($status === 403, 'sem 130, 131 e 200 a rota da Tabela Preco recusa: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM D161', array(array(
        'D161_Id' => '3', 'D024_Id' => '8', 'D024_Nome_Empresa' => 'ACME LTDA', 'Produtos' => '4',
    )));
[$status, $lista] = pedirJson('crm', 'precos', '', 'pagina=1', permissoes: array(104, 130), banco: $banco);
exigir($status === 200 && ($lista['linhas'][0]['chave'] ?? '') === '3', 'a Tabela Preco lista as tabelas do cliente: ' . json_encode($lista));

[$status] = pedirJson('crm', 'itenspreco', '', 'pagina=1', permissoes: array(104));
exigir($status === 403, 'sem 130, 131 e 200 a rota dos precos do produto recusa: ' . $status);

[$status, $lista] = pedirJson('crm', 'itenspreco', '', 'pagina=1', permissoes: array(104, 130), banco: new BancoFalso());
exigir($status === 200 && ($lista['pedeFiltro'] ?? '') !== '' && ($lista['linhas'] ?? null) === array(), 'sem a tabela o preco do produto nao lista: ' . json_encode($lista));

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM D160', array(array(
        'D160_Id' => '9', 'D001_Codigo_Produto' => 'M8', 'D001_Descricao_Produto' => 'Parafuso',
        'D160_Valor_Preco' => '9.50', 'C007_Primeiro_Nome' => 'ANA', 'D160_Data_Hora' => '2026-12-01',
    )));
[$status, $lista] = pedirJson('crm', 'itenspreco', '', 'pagina=1&D160_D161_Id=3', permissoes: array(104, 130), banco: $banco);
exigir($status === 200 && ($lista['linhas'][0]['chave'] ?? '') === '9', 'o clique na tabela abre os precos dos produtos: ' . json_encode($lista['linhas'][0] ?? $lista));
exigir(str_contains($banco->ultima('LIMIT'), 'D160_D161_Id = 3'), 'os precos filtram a tabela do cliente: ' . $banco->ultima('LIMIT'));

echo "ok\n";
