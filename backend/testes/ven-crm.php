<?php

// O C.R.M. (ven/crm): a lista padrão da T003 com a aba Pedidos (T005), a edição numa janela
// livre (edicao 'livre'), e o documento com itens por consulta().

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;

$html = Rota::atender(true, null, new BancoFalso(), permissoes: array(14), modulo: 'ven', tela: 'crm');
exigir(str_contains($html['corpo'], 'data-fx-tela="/fx/ven/crm/"') && !str_contains($html['corpo'], 'data-fx-livre'), 'o crm e a lista padrao do desktop novo');

[$status] = pedirJson('ven', 'crm', permissoes: array());
exigir($status === 403, 'sem a C029 14 nao le');

// A lista que não lê devolve a frase e o motivo do banco (Servico\Json, o mesmo texto do Html\Grade).
$banco = (new BancoFalso())->quando('FROM T003', static fn () => false);
[$status, $falha] = pedirJson('ven', 'crm', '', 'pagina=1', permissoes: array(14), banco: $banco);
exigir($status === 500 && $falha['erro'] === 'Não foi possível ler os dados na base. recusado', 'a falha de leitura traz o motivo: ' . json_encode($falha));

// A lista de orçamentos, filtrada: número, cliente (razão ou fantasia), status e o período num filtro só.
$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '2')))
    ->quando('FROM T003', array(array(
        'T003_Id' => '40', 'T003_Data_Emissao' => '2026-12-04', 'D024_Nome_Fantasia' => 'ACME',
        'D006_Codigo_CFOP' => '5102', 'Total' => '1.500,50', 'TotalRT' => '0,00', 'Status' => 'Negado - sem margem',
        'Pedidos' => '9 - Pendente - 1500.50', 'NF' => '4321', 'Contato' => 'JOAO 119999', 'Vendedor' => 'ANA', 'Supervisor' => 'CARLA',
    )));
$query = 'pagina=1&T003_Id=40&' . rawurlencode('D024_Nome_Empresa, D024_Nome_Fantasia') . '=acme'
    . '&T003_Flag_Status_Orcamento=N&T003_Data_Emissao[0]=2026-12-01&T003_Data_Emissao[1]=04/12/2026';
[$status, $lista] = pedirJson('ven', 'crm', '', $query, permissoes: array(14), banco: $banco);
exigir($status === 200 && $lista['total'] === 2 && $lista['edicao'] === 'livre', 'a lista padrao abre a edicao livre: ' . json_encode($lista['edicao'] ?? null));
exigir(array_column($lista['colunas'], 'rotulo') === array('Orçamento', 'Emissão', 'Nome fantasia', 'CFOP', 'Valor total', 'Total RT', 'Status', 'Pedidos', 'NF', 'Contato', 'Vendedor', 'Supervisor'), 'a lista leva as colunas do ven001');
exigir($lista['incluir']['permitido'] === false && ($lista['incluir']['motivo'] ?? '') !== '', 'incluir fica desabilitado com o motivo (leitura nesta leva)');
exigir(array_column($lista['abas'] ?? array(), 'rotulo', 'id') === array('' => 'Orçamentos', 'pedidos' => 'Pedidos'), 'a tela tem a aba Pedidos');
exigir($lista['linhas'][0]['chave'] === '40' && $lista['linhas'][0]['celulas'][1] === '04/12/2026' && $lista['linhas'][0]['celulas'][4] === '1.500,50', 'a linha vem pronta: ' . json_encode($lista['linhas'][0]));
exigir($lista['linhas'][0]['celulas'][6] === 'Negado - sem margem', 'o status sai do campoStatus (grid_func-callback.php:49-72)');
exigir($lista['linhas'][0]['celulas'][7] === '9 - Pendente - 1500.50' && $lista['linhas'][0]['celulas'][9] === 'JOAO 119999' && $lista['linhas'][0]['celulas'][11] === 'CARLA', 'pedidos, contato e supervisor saem da grade do ven001');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T003_C004_Id = 3'), 'so a empresa da tela');
exigir(str_contains($sql, 'T003_Id = 40') && str_contains($sql, "T003_Flag_Status_Orcamento = 'N'"), 'numero e status filtram');
exigir(str_contains($sql, "(D024_Nome_Empresa LIKE '%acme%' OR D024_Nome_Fantasia LIKE '%acme%')"), 'o filtro cliente cobre razao e fantasia');
exigir(str_contains($sql, "T003_Data_Emissao >= '2026-12-01'") && str_contains($sql, "T003_Data_Emissao <= '2026-12-04'"), 'o periodo e um filtro so e aceita iso e dd/mm/aaaa');
exigir(str_contains($sql, 'ORDER BY T003_Id DESC'), 'o numero maior primeiro');
exigir(str_contains($sql, "CONVERT('S' USING latin1)"), 'o texto do IF vai em latin1, a colacao das tabelas');
$contagem = $banco->ultima('fx_contagem');
exigir(str_starts_with($contagem, 'SELECT COUNT(*) FROM (SELECT 1 FROM T003'), 'a contagem conta a T003, nao a subconsulta dos pedidos: ' . $contagem);

// Filtro que não vale não chega ao SQL.
$banco = new BancoFalso();
pedirJson('ven', 'crm', '', 'T003_Id=1 OR 1&T003_Data_Emissao[0]=31/02/2026', permissoes: array(14), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir(!str_contains($sql, 'T003_Id = 1') && !str_contains($sql, 'T003_Data_Emissao >='), 'filtro invalido nao chega ao SQL: ' . $sql);

// A aba Pedidos: a T005 sem os agrupados, com o status gravado.
$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T005', array(array(
        'T005_Id' => '9', 'T005_Data_Emissao' => '2026-12-03', 'D024_Nome_Fantasia' => 'ACME',
        'Total' => '80,00', 'TotalRT' => '0,00', 'Estoque' => 'PE', 'NF' => '100', 'T005_Nome_Status' => 'Pendente', 'Vendedor' => 'BRUNO',
    )));
[$status, $lista] = pedirJson('ven', 'crm', 'lista/pedidos', 'pagina=1', permissoes: array(14), banco: $banco);
exigir($status === 200 && $lista['edicao'] === 'livre' && $lista['linhas'][0]['celulas'][7] === 'Pendente', 'a aba pedidos usa o nome gravado na T005');
exigir($lista['linhas'][0]['celulas'][5] === 'PE' && $lista['linhas'][0]['celulas'][6] === '100', 'estoque e nota saem da grade do ven002 (grid.php:99 e 107)');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T005_C004_Id = 3') && str_contains($sql, 'T005_T005_Id_Agrupado <= 0'), 'o pedido agrupado fica de fora (ven002/grid.php:136)');

// O documento da janela livre: cabeçalho, painel (totais e alçada), vínculos e itens.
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
    ->quando('FROM T005', array(array('T005_Id' => '9')))
    ->quando('FROM T004', array(array(
        'T004_Id' => '1', 'T004_Item' => '1', 'T004_Codigo_Produto' => 'M8', 'T004_Descricao_Produto' => 'Parafuso',
        'D037_Unidade' => 'UN', 'T004_Quantidade' => '100', 'T004_Valor_Preco_Tabela' => '15.8',
        'T004_Percentual_Desconto' => '5', 'T004_Valor_Preco_Unitario' => '15.01', 'T004_Valor_Total_Preco' => '1501',
        'Marca' => 'CISER', 'Estoque' => '1200', 'OC' => '40',
    )))
    ->quando('fx_condicao_pagamento', array(array('prazos' => '28'), array('prazos' => '28/35/42')))
    ->quando('FROM T089', array(array(
        'numero' => '1', 'prazo' => '28', 'vencimento' => '2027-01-01', 'valor' => '750.50',
    ), array(
        'numero' => '2', 'prazo' => '42', 'vencimento' => '2027-01-15', 'valor' => '750.50',
    )));
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
exigir($status === 200 && $documento['titulo'] === 'Orçamento Nº 40', 'o documento tem titulo');
exigir($documento['documentoCliente'] === '33.000.167/0001-01' && $documento['ordemCompra'] === 'OC-118' && $documento['observacao'] === 'Entregar no galpao 2.', 'o cabecalho traz o documento do cliente (d024/Lista.php) e os campos do form do ven001 (form.php:325-333)');
exigir($documento['listaPreco'] === 'Preço 1' && $documento['forma'] === 'Boleto' && $documento['validade'] === '07/12/2026', 'lista, forma e validade saem do form do ven001 (form.php:311, 321 e 326)');
exigir($documento['condicoes'] === array('28', '28/35/42'), 'a condicao e a da faixa em que o total cai (docs/adr/0021)');
exigir($documento['prazoMedio'] === '35' && $documento['parcelas'][0]['vencimento'] === '01/01/2027' && $documento['parcelas'][1]['valor'] === '750,50', 'as parcelas gravadas saem da T089: ' . json_encode($documento['parcelas'] ?? null));
exigir($documento['totais'] === array('tabela' => '1.580,00', 'desconto' => '79,00', 'descontoPercentual' => '5,0', 'produtos' => '1.501,00', 'frete' => '0,00', 'total' => '1.501,00'), 'os totais gravados da T003 saem prontos: ' . json_encode($documento['totais'] ?? null));
exigir($documento['status'] === 'Pendente' && $documento['alcada'] === '', 'o status sai puro e sem alcada quando nao foi negado');
exigir($documento['aprovacao'] === '' && $documento['anexos'] === 0 && $documento['historico'] === array(), 'aprovacao, anexos e historico saem vazios: a base ainda nao tem o eixo');
exigir($documento['vinculos'] === array(array('tipo' => 'pedido', 'id' => '9', 'rotulo' => 'Pedido Nº 9')), 'o orcamento aponta o pedido que nao esta cancelado');
exigir($documento['itens'][0]['quantidade'] === '100,000' && $documento['itens'][0]['total'] === '1.501,00', 'o item traz quantidade e total');
exigir($documento['itens'][0]['precoTabela'] === '15,80' && $documento['itens'][0]['desconto'] === '5,0' && $documento['itens'][0]['precoVenda'] === '15,01', 'o item traz os precos da grade do legado (ven002/grid.php:351-352)');
exigir($documento['precoBruto'] === false && $documento['itens'][0]['marca'] === 'CISER' && $documento['itens'][0]['estoque'] === '1.200,00' && $documento['itens'][0]['oc'] === '40,00' && $documento['itens'][0]['op'] === '', 'marca, estoque e OC saem da grade de itens (ven001/grid.php:351, 358 e 382)');
exigir(str_contains($banco->ultima('FROM T005'), "T005_Flag_Status != '8'"), 'pedido cancelado nao vincula');

// C031 precopadraoVendaProduto = bruto troca o preço do item (ven001/grid.php:302 e 408-411).
$banco = (new BancoFalso())
    ->quando('FROM T003', array($linhaT003))
    ->quando('FROM T004', array(array(
        'T004_Id' => '1', 'T004_Item' => '1', 'T004_Codigo_Produto' => 'M8', 'T004_Descricao_Produto' => 'Parafuso',
        'D037_Unidade' => 'UN', 'T004_Quantidade' => '2',
        'T004_Valor_Preco_Original_Bruto' => '10', 'T004_Percentual_Desconto_Bruto' => '10', 'T004_Valor_Preco_Bruto' => '9',
    )));
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco, hardness: array('C031' => array('precopadraoVendaProduto' => 'bruto')));
exigir($status === 200 && $documento['precoBruto'] === true && $documento['itens'][0]['precoTabela'] === '10,00' && $documento['itens'][0]['desconto'] === '10,0' && $documento['itens'][0]['precoVenda'] === '9,00' && $documento['itens'][0]['total'] === '18,00', 'preco bruto troca as colunas do item: ' . json_encode($documento['itens'][0] ?? null));

// O orçamento negado separa o status da observação da alçada.
$banco = (new BancoFalso())
    ->quando('FROM T003', array(array_merge($linhaT003, array(
        'T003_Flag_Status_Orcamento' => 'N',
        'T003_Liberou_Alcada_Observacao_Nao_Liberado' => ' sem margem ',
    ))))
    ->quando('FROM T005', array())
    ->quando('FROM T004', array());
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
exigir($status === 200 && $documento['status'] === 'Negado' && $documento['alcada'] === 'sem margem', 'o negado leva a observacao da alcada em separado (grid_func-callback.php:49-72)');
exigir($documento['aprovacao'] === '' && $documento['anexos'] === 0 && $documento['historico'] === array(), 'o negado nao inventa o eixo de aprovacao');

[$status] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=abc', permissoes: array(14), banco: new BancoFalso());
exigir($status === 404, 'id invalido nao le');

echo "ok\n";
