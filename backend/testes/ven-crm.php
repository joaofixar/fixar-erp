<?php

// O C.R.M. (ven/crm): a lista padrão da T003 com a aba Pedidos (T005), a edição numa janela
// livre (edicao 'livre'), e o documento com itens por consulta().

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;

$html = Rota::atender(true, new BancoFalso(), permissoes: array(14), modulo: 'ven', tela: 'crm');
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
    ->quando('fx_contar', array(array('fx_valor' => 'N', 'fx_quantos' => '3'), array('fx_valor' => 'L', 'fx_quantos' => '2'), array('fx_valor' => 'X', 'fx_quantos' => '1')))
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
$status = array_values(array_filter($lista['colunas'], static fn (array $coluna): bool => $coluna['rotulo'] === 'Status'))[0] ?? array();
exigir(($status['tons']['cancelado'] ?? '') === 'apagado' && ($status['tons']['análise'] ?? '') === 'atencao' && ($status['tons']['aprovado'] ?? '') === 'sucesso', 'o status leva o tom da etiqueta, em minusculas: ' . json_encode($status));
exigir($lista['incluir']['permitido'] === true, 'incluir abre o orçamento novo: ' . json_encode($lista['incluir'] ?? null));

// A barra de contagem por status: com o resto do filtro, sem o próprio status; o valor fora das opções fica de fora.
$sqlDaContagem = $banco->ultima('fx_contar');
exigir(str_contains($sqlDaContagem, 'T003_Id = 40') && !str_contains($sqlDaContagem, "T003_Flag_Status_Orcamento = 'N'") && str_contains($sqlDaContagem, 'GROUP BY fx_valor'), 'a contagem ignora o proprio filtro: ' . $sqlDaContagem);
exigir(($lista['contagem'] ?? null) === array('filtro' => 'T003_Flag_Status_Orcamento', 'valores' => array(
    array('valor' => 'N', 'rotulo' => 'Negado', 'quantidade' => 3, 'tom' => 'perigo'),
    array('valor' => 'L', 'rotulo' => 'Análise', 'quantidade' => 2, 'tom' => 'atencao'),
)), 'a contagem por status: ' . json_encode($lista['contagem'] ?? null));
$pedidosDaLista = array_values(array_filter($lista['colunas'], static fn (array $coluna): bool => $coluna['rotulo'] === 'Pedidos'))[0] ?? array();
exigir(($pedidosDaLista['abreAba'] ?? '') === 'pedidos', 'o numero do pedido abre o pedido: ' . json_encode($pedidosDaLista));
exigir(($lista['abas'] ?? array()) === array(), 'os pedidos sairam da aba e tem opcao propria (ven/pedidos)');
exigir($lista['linhas'][0]['chave'] === '40' && $lista['linhas'][0]['celulas'][1] === '04/12/2026' && $lista['linhas'][0]['celulas'][4] === '1.500,50', 'a linha vem pronta: ' . json_encode($lista['linhas'][0]));
exigir($lista['linhas'][0]['celulas'][6] === 'Negado - sem margem', 'o status sai do campoStatus (grid_func-callback.php:49-72)');
exigir($lista['linhas'][0]['celulas'][7] === '9 - Pendente - 1500.50' && $lista['linhas'][0]['celulas'][9] === 'JOAO 119999' && $lista['linhas'][0]['celulas'][11] === 'CARLA', 'pedidos, contato e supervisor saem da grade do ven001');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T003_C004_Id = 3'), 'so a empresa da tela');
exigir(str_contains($sql, 'T003_Id = 40') && str_contains($sql, "T003_Flag_Status_Orcamento = 'N'"), 'numero e status filtram');
exigir(str_contains($sql, "(D024_Nome_Empresa LIKE '%acme%' OR D024_Nome_Fantasia LIKE '%acme%')"), 'o filtro cliente cobre razao e fantasia');
exigir(str_contains($sql, "T003_Data_Emissao >= '2026-12-01'") && str_contains($sql, "T003_Data_Emissao < '2026-12-05'"), 'o periodo e um filtro so e aceita iso e dd/mm/aaaa');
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
[$status, $lista] = pedirJson('ven', 'pedidos', '', 'pagina=1', permissoes: array(14), banco: $banco);
exigir($status === 200 && $lista['edicao'] === 'livre' && $lista['linhas'][0]['celulas'][7] === 'Pendente', 'a lista de pedidos usa o nome gravado na T005: ' . json_encode($lista));
exigir(($lista['inclui'] ?? null) !== true, 'pedido nasce do orcamento: sem Incluir');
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
        'Marca' => 'CISER', 'Estoque' => '1200', 'OC' => '40', 'CfopItem' => '5102',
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
exigir($documento['listaPreco'] === 'Preço 1' && $documento['validade'] === '07/12/2026' && !array_key_exists('forma', $documento) && !array_key_exists('cfop', $documento), 'lista e validade ficam; forma e CFOP de cabecalho nao voltam');
exigir($documento['itens'][0]['cfop'] === '5102', 'o CFOP do item sai da regra, so leitura');
exigir($documento['condicoes'] === array('28', '28/35/42'), 'a condicao e a da faixa em que o total cai (docs/adr/0021)');
exigir($documento['prazoMedio'] === '35' && $documento['parcelas'][0]['vencimento'] === '01/01/2027' && $documento['parcelas'][1]['valor'] === '750,50', 'as parcelas gravadas saem da T089: ' . json_encode($documento['parcelas'] ?? null));
exigir(array_diff_key($documento['totais'], array('tributos' => 1)) === array('tabela' => '1.580,00', 'desconto' => '79,00', 'descontoPercentual' => '5,0', 'produtos' => '1.501,00', 'frete' => '0,00', 'total' => '1.501,00') && ($documento['totais']['tributos']['total'] ?? '') === '0,00', 'os totais gravados da T003 saem prontos: ' . json_encode($documento['totais'] ?? null));
exigir($documento['status'] === 'Pendente' && $documento['alcada'] === '', 'o status sai puro e sem alcada quando nao foi negado');
exigir($documento['aprovacao'] === '' && $documento['anexos'] === 0 && $documento['historico'] === array(), 'aprovacao, anexos e historico saem vazios: a base ainda nao tem o eixo');
exigir($documento['vinculos'] === array(array('tipo' => 'pedido', 'id' => '9', 'rotulo' => 'Pedido Nº 9')), 'o orcamento aponta o pedido que nao esta cancelado');
exigir($documento['gravar']['permitido'] === false && $documento['gerar']['permitido'] === true && $documento['editarItens']['permitido'] === true, 'pedido gerado trava o cabecalho e deixa gerar de novo e incluir item: ' . json_encode(array($documento['gravar'] ?? null, $documento['gerar'] ?? null, $documento['editarItens'] ?? null)));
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

// A análise da alçada pela liberação: 1 aguarda com o motivo, 2 aprovou (quem e quando), 3 negou.
foreach (array(
    array(array('T003_Flag_Status_Liberacao' => '1', 'T003_Motivo_Pedido_Liberacao' => 'Desconto acima'), 'Aguardando', 'Aguardando a análise comercial: Desconto acima'),
    array(array('T003_Flag_Status_Liberacao' => '2', 'Liberou' => 'BRUNO', 'T003_Liberou_Alcada_Data' => '2026-12-04 09:58:00'), 'Aprovada', 'Aprovada por BRUNO em 04/12/2026.'),
    array(array('T003_Flag_Status_Liberacao' => '3', 'T003_Flag_Status_Orcamento' => 'N', 'Liberou' => 'BRUNO', 'T003_Liberou_Alcada_Data' => '2026-12-04 09:58:00', 'T003_Liberou_Alcada_Observacao_Nao_Liberado' => 'sem margem'), 'Negada', 'Negada por BRUNO em 04/12/2026: sem margem'),
    // 0 e 4 são conferidos de novo ao abrir (AlcadaDaSessao): sem faixas nem desconto, não exige.
    array(array('T003_Flag_Status_Liberacao' => '0'), 'Não exige', ''),
    array(array('T003_Flag_Status_Liberacao' => '4', 'T003_Motivo_Pedido_Liberacao' => 'antigo'), 'Não exige', ''),
) as [$mais, $aprovacao, $nota]) {
    $banco = (new BancoFalso())->quando('FROM T003', array(array_merge($linhaT003, $mais)))->quando('FROM T005', array())->quando('FROM T004', array());
    [, $daAlcada] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
    exigir(($daAlcada['aprovacao'] ?? null) === $aprovacao && ($daAlcada['alcada'] ?? null) === $nota, 'a alcada na liberacao ' . $mais['T003_Flag_Status_Liberacao'] . ': ' . json_encode(array($daAlcada['aprovacao'] ?? null, $daAlcada['alcada'] ?? null)));
    $geraJa = !in_array($mais['T003_Flag_Status_Liberacao'], array('1'), true);
    exigir(($daAlcada['gerar']['permitido'] ?? null) === $geraJa, 'gerar pedido na liberacao ' . $mais['T003_Flag_Status_Liberacao'] . ': ' . json_encode($daAlcada['gerar'] ?? null));
}

// Ao abrir, o desconto acima do limite (vazio = 0) pede o diretor: exige aprovação, e o Gerar trava.
$banco = (new BancoFalso())
    ->quando('AS original', array(array('original' => '100', 'praticado' => '80')))
    ->quando('C007_Flag_Vendedor FROM C007', array(array('C007_Flag_Vendedor' => 'N')))
    ->quando('FROM T003', array(array_merge($linhaT003, array('T003_Flag_Status_Liberacao' => '0', 'produtos' => '100', 'total' => '80'))))
    ->quando('FROM T005', array())->quando('FROM T004', array());
[, $daAlcada] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
exigir(($daAlcada['aprovacao'] ?? null) === 'Exige aprovação' && ($daAlcada['alcada'] ?? null) === 'O desconto de 20,00% passa de 0,00%.' && ($daAlcada['gerar']['permitido'] ?? true) === false && $banco->passos === array(), 'a alcada ao vivo so le: ' . json_encode(array($daAlcada['aprovacao'] ?? null, $daAlcada['alcada'] ?? null, $daAlcada['gerar'] ?? null)));
exigir($documento['aprovacao'] === '' && $documento['anexos'] === 0 && $documento['historico'] === array(), 'o negado nao inventa o eixo de aprovacao');

[$status] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=abc', permissoes: array(14), banco: new BancoFalso());
exigir($status === 404, 'id invalido nao le');

// Gravar o orçamento (ven001/form_func-ajax.php:1112, T003.php restricaoTravar:201).
$clientePronto = array(array(
    'D024_Id' => '8', 'D024_Nome_Fantasia' => 'ACME', 'D024_Nome_Empresa' => 'ACME LTDA',
    'D024_Flag_Lista_Preco' => '1', 'D024_Flag_Contribuinte' => '1', 'D024_C004_Id' => '3',
    'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S', 'Documento' => '33.000.167/0001-01',
));
$gravar = static function (array $post, BancoFalso $banco, array $permissoes = array(14)) {
    return pedirJson('ven', 'crm', 'comando/gravar', post: $post, envio: true, permissoes: $permissoes, banco: $banco, usuario: 7);
};

[$status] = pedirJson('ven', 'crm', 'comando/gravar', post: array('cliente' => '8'), envio: true, permissoes: array());
exigir($status === 403, 'sem a C029 14 nao grava');

$banco = new BancoFalso();
[, $recusa] = $gravar(array('cliente' => ''), $banco);
exigir(($recusa['ok'] ?? true) === false && ($recusa['erros']['cliente'] ?? '') === 'Não pode ser vazio.', 'sem cliente nao grava: ' . json_encode($recusa));
exigir($banco->passos === array(), 'sem cliente nao chega insert');

$banco = (new BancoFalso())->quando('FROM D024', array(array(
    'D024_Id' => '8', 'D024_Flag_Lista_Preco' => '', 'D024_Flag_Contribuinte' => '1',
    'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S', 'D024_C004_Id' => '0',
)));
[, $recusa] = $gravar(array('cliente' => '8'), $banco);
exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['erros']['cliente'] ?? ''), 'LISTA PREÇO'), 'cliente sem lista de preco: ' . json_encode($recusa));
exigir($banco->passos === array(), 'cliente incompleto nao grava');

$banco = (new BancoFalso())->quando('FROM D024', array(array(
    'D024_Id' => '8', 'D024_Flag_Lista_Preco' => '2', 'D024_Flag_Contribuinte' => '-2',
    'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S', 'D024_C004_Id' => '0',
)));
[, $recusa] = $gravar(array('cliente' => '8'), $banco);
exigir(str_contains((string) ($recusa['erros']['cliente'] ?? ''), 'TIPO'), 'cliente sem tipo: ' . json_encode($recusa));

$banco = (new BancoFalso(array(), '41'))
    ->quando('FROM D024', $clientePronto)
    ->quando('FROM D006', array(array('D006_Id' => '5')))
    ->quando('FROM T005', array());
[, $gravou] = $gravar(array(
    'cliente' => '8', 'condicao' => '28/35', 'forma' => 'Boleto', 'validade' => '07/12/2026',
    'frete' => '12,50', 'cfop' => '5102', 'ordemCompra' => 'OC-1', 'prazoEntrega' => '10 DIAS',
    'observacao' => 'Galpao', 'listaPreco' => '9', 'vendedor' => 'OUTRO', 'emissao' => '1999-01-01',
    'documentoCliente' => '00.000.000/0001-00',
), $banco);
exigir(($gravou['ok'] ?? false) === true && $gravou['chave'] === '41', 'o orçamento novo nasce: ' . json_encode($gravou));
$insert = implode("\n", $banco->passos);
exigir(str_contains($insert, 'INSERT INTO T003'), 'grava o cabecalho');
exigir(str_contains($insert, 'T003_C004_Id') && str_contains($insert, '3'), 'a empresa da sessao');
exigir(str_contains($insert, 'CURDATE()'), 'a emissao de hoje');
exigir(str_contains($insert, 'T003_C007_Id_Vendedor_Interno') && str_contains($insert, '7'), 'o usuario como vendedor interno');
exigir(str_contains($insert, "T003_Flag_Status_Orcamento") && str_contains($insert, "'P'"), 'nasce Pendente');
exigir(str_contains($insert, 'T003_Flag_Acp') && str_contains($insert, "'6'"), 'nasce como NFe, o padrao do ven001 (sem tipo a NF-e para no VEN012)');
exigir(str_contains($insert, "T003_Flag_Lista_Preco") && str_contains($insert, "'1'"), 'a lista de preco vem do cliente, nao do post');
exigir(!str_contains($insert, '1999-01-01') && !str_contains($insert, 'OUTRO') && !str_contains($insert, '00.000.000/0001-00'), 'vendedor, emissao e documento nao sao editaveis');
exigir(!str_contains($insert, 'Boleto') && !str_contains($insert, '12.50') && str_contains($insert, '07/12/2026'), 'forma e o frete digitado no novo nao gravam; a validade grava');
exigir(str_contains($insert, 'T003_Flag_Frete') && str_contains($insert, "'9'") && str_contains($insert, '0.00'), 'documento novo sem opcao nasce sem frete e com valor zero');
exigir(!str_contains($insert, 'T003_D006_Id') && !str_contains($insert, '5102'), 'o cabecalho nao grava CFOP');
exigir(str_contains($insert, 'OC-1') && str_contains($insert, '10 DIAS') && str_contains($insert, 'Galpao'), 'ordem, prazo e observacao');
exigir(str_contains($insert, 'INSERT INTO T089') && str_contains($insert, '28') && str_contains($insert, '35'), 'a condicao gravada vira parcela');

// O destino da mercadoria (ven001/form_func-ajax.php:811-839): o do cliente, ou o tipo de
// contribuinte com definirDestinoVendaTipoCliente; o que a janela manda vale mais.
$destinoGravado = static function (BancoFalso $banco): string {
    preg_match("/T003_Flag_Destino_Produto[^']*'([^']*)'/", implode("\n", $banco->passos), $casou);
    preg_match('/INSERT INTO T003 \(([^)]+)\) VALUES \((.+)\)$/m', implode("\n", $banco->passos), $insert);
    $colunas = array_map('trim', explode(',', $insert[1] ?? ''));
    $i = array_search('T003_Flag_Destino_Produto', $colunas, true);
    if ($i === false) {
        return '-';
    }
    preg_match_all("/'[^']*'|[^,]+/", $insert[2], $partes);
    return trim((string) ($partes[0][$i] ?? ''), " '");
};
$comDestino = array(array_merge($clientePronto[0], array('D024_Flag_Destino_Produto' => '2')));
$banco = (new BancoFalso(array(), '41'))->quando('FROM D024', $comDestino)->quando('FROM T005', array());
$gravar(array('cliente' => '8'), $banco);
exigir($destinoGravado($banco) === '2', 'o orçamento novo leva o destino do cliente: ' . $destinoGravado($banco));
$banco = (new BancoFalso(array(), '41'))->quando('FROM D024', $comDestino)->quando('FROM T005', array());
$gravar(array('cliente' => '8', 'destino' => '5'), $banco);
exigir($destinoGravado($banco) === '5', 'o destino escolhido na janela vale: ' . $destinoGravado($banco));
$industria = array(array_merge($clientePronto[0], array('D024_Flag_Contribuinte' => '5')));
$banco = (new BancoFalso(array(), '41'))->quando('FROM D024', $industria)->quando('FROM T005', array());
pedirJson('ven', 'crm', 'comando/gravar', post: array('cliente' => '8'), envio: true, permissoes: array(14), banco: $banco, usuario: 7, hardness: array('C031' => array('definirDestinoVendaTipoCliente' => 'S')));
exigir($destinoGravado($banco) === '1', 'contribuinte indústria vira industrialização: ' . $destinoGravado($banco));
$banco = (new BancoFalso(array(), '41'))->quando('FROM D024', $industria)->quando('FROM T005', array());
$gravar(array('cliente' => '8'), $banco);
exigir($destinoGravado($banco) === '', 'sem a configuração e sem destino no cliente, fica vazio: ' . $destinoGravado($banco));

$banco = (new BancoFalso())
    ->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '9')));
[, $alheia, $banco] = $gravar(array('chave' => '40', 'cliente' => '8', 'observacao' => 'x'), $banco);
exigir(($alheia['ok'] ?? true) === false && $banco->passos === array(), 'outra empresa nao grava: ' . json_encode($alheia));

$banco = new BancoFalso();
[$status] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
exigir($status === 404 && str_contains($banco->ultima('FROM T003'), 'T003_C004_Id = 3'), 'outra empresa nao le: a consulta exige a empresa da tela');

// O rascunho do Incluir: Pendente, emissão de hoje, vendedor da sessão.
$banco = (new BancoFalso())->quando('FROM C007', array(array('C007_Primeiro_Nome' => 'ANA')));
[$status, $novo] = pedirJson('ven', 'crm', 'consulta/novo', permissoes: array(14), banco: $banco, usuario: 7);
exigir($status === 200 && $novo['status'] === 'Pendente' && $novo['emissao'] === date('d/m/Y') && $novo['vendedor'] === 'ANA' && $novo['fretePorConta'] === '9' && $novo['totais']['frete'] === '0,00', 'o novo nasce pendente, hoje, no vendedor, sem frete: ' . json_encode($novo));
exigir(str_contains($banco->ultima('FROM C007'), 'C007_Id = 7'), 'o vendedor e o usuario da sessao');

// Itens: procura na Empresa, grava a linha e os totais, recusa quantidade e preço.
$produto = array(array(
    'D009_Id' => '15', 'D009_C004_Id' => '3', 'D001_Codigo_Produto' => 'M8',
    'D001_Descricao_Produto' => 'Parafuso', 'D037_Id' => '3', 'D037_Unidade' => 'UN',
    'D001_D005_Id' => '9', 'D001_Flag_Origem_Produto' => '0', 'D009_Quantidade_Estoque_Liquido' => '120.00',
));
$orcamentoAberto = array(array(
    'T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_D024_Id' => '8', 'T003_Data_Emissao' => '2026-12-04',
    'T003_Valor_Frete' => '0', 'T003_D006_Id' => '5',
));
$regraCfop = array(array('D006_Id' => '5', 'D006_Codigo_CFOP' => '5102'));
$item = static function (array $post, BancoFalso $banco, array $hardness = array()) {
    return pedirJson('ven', 'crm', 'comando/item', post: $post, envio: true, permissoes: array(14), banco: $banco, hardness: $hardness);
};
$bancoItens = static fn (array $produto, array $linhas = array()): BancoFalso => (new BancoFalso())
    ->quando('retornaCFOP', $regraCfop)
    ->quando('FROM D009', $produto)
    ->quando('FROM T003', $orcamentoAberto)
    ->quando('FROM T004', $linhas);

[$status, $busca] = pedirJson('ven', 'crm', 'consulta/produtos', 'q=paraf', permissoes: array(14), banco: $bancoItens($produto));
exigir($status === 200 && ($busca['opcoes'][0]['valor'] ?? '') === '15' && ($busca['opcoes'][0]['rotulo'] ?? '') === 'M8 Parafuso', 'a procura acha o produto pelo texto: ' . json_encode($busca));
$banco = $bancoItens($produto);
pedirJson('ven', 'crm', 'consulta/produtos', 'q=paraf', permissoes: array(14), banco: $banco);
exigir(str_contains($banco->ultima('FROM D009'), 'D009_C004_Id = 3') && str_contains($banco->ultima('FROM D009'), 'paraf') && str_contains($banco->ultima('FROM D009'), 'LIMIT 20'), 'codigo ou descricao, na empresa, no maximo vinte');
[$status, $vazia] = pedirJson('ven', 'crm', 'consulta/produtos', 'q=', permissoes: array(14), banco: new BancoFalso());
exigir($status === 200 && $vazia['opcoes'] === array(), 'procura de produto vazia nao lista o catalogo');

$banco = $bancoItens(array(array('D009_Id' => '15', 'D009_C004_Id' => '9', 'D001_Codigo_Produto' => 'M8', 'D001_Descricao_Produto' => 'Parafuso', 'D037_Unidade' => 'UN')));
[$status, $busca] = pedirJson('ven', 'crm', 'consulta/produtos', 'q=M8', permissoes: array(14), banco: $banco);
exigir($status === 200 && ($busca['opcoes'] ?? array()) === array(), 'produto de outra empresa nao aparece');

$banco = $bancoItens($produto);
[, $gravou] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '2', 'desconto' => '10', 'preco' => '9'), $banco);
exigir(($gravou['ok'] ?? false) === true, 'incluir o item: ' . json_encode($gravou));
$sql = implode("\n", $banco->passos);
exigir(str_contains($sql, 'T004_Quantidade') && str_contains($sql, '2.000'), 'grava a quantidade: ' . $sql);
exigir(str_contains($sql, 'T004_Percentual_Desconto') && str_contains($sql, '10.0'), 'grava o desconto');
exigir(str_contains($sql, 'T004_Valor_Preco_Unitario') && str_contains($sql, '9.00') && str_contains($sql, 'T004_Valor_Total_Preco') && str_contains($sql, '18.00'), 'grava preco e total da linha');
exigir(str_contains($sql, 'T004_D006_Id') && str_contains($sql, '5'), 'o item grava o CFOP da regra');
exigir(preg_match('/T004_Valor_Preco_Original\b/', $sql) === 1 && str_contains($sql, 'T004_Valor_Preco_Sem_Desconto_Unitario') && str_contains($sql, '10.00'), 'o preço de tabela (10.00) também vai para o original e o sem desconto, que a alçada do legado usa: ' . $sql);
exigir(str_contains($sql, 'T003_Valor_Total_Produtos_Sem_Desconto') && str_contains($sql, '20.00') && str_contains($sql, 'T003_Valor_Desconto') && str_contains($sql, '2.00') && str_contains($sql, 'T003_Valor_Total_Produtos') && str_contains($sql, '18.00'), 'recalcula os totais do documento');

$banco = $bancoItens($produto);
[, $recusa] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '0', 'preco' => '9'), $banco);
exigir(($recusa['erros']['quantidade'] ?? '') === 'Tem que ser um número maior que zero.' && $banco->passos === array(), 'quantidade que nao e maior que zero: ' . json_encode($recusa));

$banco = $bancoItens($produto);
[, $recusa] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '0'), $banco);
exigir(($recusa['erros']['preco'] ?? '') === 'Tem que ser um número maior que zero.' && $banco->passos === array(), 'preco zero recusa: ' . json_encode($recusa));

$banco = $bancoItens($produto);
[, $gravou] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '0'), $banco, array('C031' => array('permitirPrecoZeradoOrcamento' => 'S')));
exigir(($gravou['ok'] ?? false) === true, 'a empresa que permite preco zerado grava: ' . json_encode($gravou));

$banco = $bancoItens(array(array('D009_Id' => '15', 'D009_C004_Id' => '9', 'D001_Codigo_Produto' => 'M8', 'D001_Descricao_Produto' => 'Parafuso', 'D037_Id' => '3', 'D037_Unidade' => 'UN')));
[, $recusa] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '9'), $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'produto de outra empresa nao entra: ' . json_encode($recusa));

$banco = $bancoItens($produto);
[, $gravou] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '2', 'desconto' => '10', 'preco' => '9'), $banco, array('C031' => array('precopadraoVendaProduto' => 'bruto')));
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T004_Valor_Preco_Bruto') && str_contains($sql, 'T004_Percentual_Desconto_Bruto') && str_contains($sql, 'T004_Valor_Preco_Original_Bruto'), 'preco bruto grava as colunas brutas: ' . $sql);

$banco = $bancoItens($produto, array(
    array('T004_Id' => '1', 'T004_Item' => '1', 'T004_Quantidade' => '2', 'T004_Valor_Preco_Tabela' => '10', 'T004_Valor_Preco_Unitario' => '9', 'T004_Valor_Total_Preco' => '18'),
    array('T004_Id' => '2', 'T004_Item' => '2', 'T004_Quantidade' => '1', 'T004_Valor_Preco_Tabela' => '5', 'T004_Valor_Preco_Unitario' => '5', 'T004_Valor_Total_Preco' => '5'),
));
[, $apagou] = $item(array('acao' => 'remover', 'chave' => '40', 'item' => '1'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($apagou['ok'] ?? false) === true && str_contains($sql, 'DELETE FROM T004') && str_contains($sql, 'T004_Id = 1'), 'remove a linha: ' . json_encode($apagou));
exigir(str_contains($sql, 'T004_Item = 1') && str_contains($sql, 'T004_Id = 2'), 'renumera a que ficou');
exigir(str_contains($sql, 'T003_Valor_Total_Produtos') && str_contains($sql, '5.00'), 'o total do documento perde a linha');

// Parcelas: a condição divide o total, "a combinar" apaga, editar redistribui.
$banco = (new BancoFalso())
    ->quando('FROM T003', array(array(
        'T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_Data_Emissao' => '2026-12-04',
        'T003_Valor_Total_Produtos' => '100', 'T003_Valor_Frete' => '0',
    )))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clientePronto)
    ->quando('FROM C004', array());
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '8', 'condicao' => '28/35/42', 'frete' => '0'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, '33.34') && substr_count($sql, '33.33') >= 2, 'sem juros a soma das parcelas e o total: ' . $sql);
exigir(str_contains($sql, '2027-01-01') && str_contains($sql, '2027-01-08') && str_contains($sql, '2027-01-15'), 'vencimento e a emissao mais o prazo');

$banco = (new BancoFalso())
    ->quando('FROM T003', array(array(
        'T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_Data_Emissao' => '2026-12-04',
        'T003_Valor_Total_Produtos' => '100', 'T003_Valor_Frete' => '0',
    )))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clientePronto);
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '8', 'condicao' => 'A combinar'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'DELETE FROM T089') && !str_contains($sql, 'INSERT INTO T089'), 'a combinar apaga as parcelas: ' . $sql);

$parcelasGravadas = array(
    array('T089_Id' => '1', 'T089_Numero_Parcela' => '1', 'T089_Prazos_Dias' => '28', 'T089_Data_Vencimento' => '2027-01-01', 'T089_Valor_Parcela' => '33.34'),
    array('T089_Id' => '2', 'T089_Numero_Parcela' => '2', 'T089_Prazos_Dias' => '35', 'T089_Data_Vencimento' => '2027-01-08', 'T089_Valor_Parcela' => '33.33'),
    array('T089_Id' => '3', 'T089_Numero_Parcela' => '3', 'T089_Prazos_Dias' => '42', 'T089_Data_Vencimento' => '2027-01-15', 'T089_Valor_Parcela' => '33.33'),
);
$parcela = static function (array $post, BancoFalso $banco) {
    return pedirJson('ven', 'crm', 'comando/parcela', post: $post, envio: true, permissoes: array(14), banco: $banco);
};
$bancoParcela = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM T089', $parcelasGravadas)
    ->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_Data_Emissao' => '2026-12-04', 'D024_C007_Vendedor_Interno' => '7')))
    ->quando('FROM T005', array());
$banco = $bancoParcela();
[, $editou] = $parcela(array('chave' => '40', 'numero' => '1', 'valor' => '40'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($editou['ok'] ?? false) === true && str_contains($sql, '30.00'), 'o restante se redistribui nas seguintes: ' . json_encode($editou) . $sql);
exigir(str_contains($sql, '28') && str_contains($sql, '35') && str_contains($sql, '42'), 'a ordem dos prazos fica');

$banco = $bancoParcela();
[, $recusa] = $parcela(array('chave' => '40', 'numero' => '1', 'valor' => '-1'), $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'parcela negativa recusa: ' . json_encode($recusa));

$banco = $bancoParcela();
[, $recusa] = $parcela(array('chave' => '40', 'numero' => '2', 'prazo' => '10'), $banco);
exigir(($recusa['geral'] ?? $recusa['erros']['prazo'] ?? '') === 'Prazo digitado não pode ser menor que os prazos anteriores e nem maior que prazos posteriores.', 'prazo fora de ordem: ' . json_encode($recusa));

$banco = $bancoParcela();
[, $recusa] = $parcela(array('chave' => '40', 'numero' => '1', 'vencimento' => '01/12/2026'), $banco);
exigir(str_contains((string) ($recusa['erros']['vencimento'] ?? $recusa['geral'] ?? ''), 'não pode ser menor'), 'vencimento anterior a emissao: ' . json_encode($recusa));

// Vendedor de fato (C007_Flag_Vendedor V): só o valor da parcela.
$banco = $bancoParcela()->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'V')));
[, $recusa] = $parcela(array('chave' => '40', 'numero' => '2', 'prazo' => '36'), $banco);
exigir(($recusa['geral'] ?? '') === Fx\Prog\Ven\Crm\Parcelas::SO_VALOR && $banco->passos === array(), 'vendedor V nao troca prazo: ' . json_encode($recusa));
$banco = $bancoParcela()->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'V')));
[, $recusa] = $parcela(array('chave' => '40', 'numero' => '1', 'vencimento' => '10/01/2027'), $banco);
exigir(($recusa['geral'] ?? '') === Fx\Prog\Ven\Crm\Parcelas::SO_VALOR, 'vendedor V nao troca vencimento');
$banco = $bancoParcela()->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'V')));
[, $editou] = $parcela(array('chave' => '40', 'numero' => '1', 'valor' => '40'), $banco);
exigir(($editou['ok'] ?? false) === true, 'vendedor V troca o valor: ' . json_encode($editou));
$banco = $bancoParcela()->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'S')));
[, $editou] = $parcela(array('chave' => '40', 'numero' => '2', 'prazo' => '36'), $banco);
exigir(($editou['ok'] ?? false) === true, 'outro vendedor segue trocando o prazo: ' . json_encode($editou));

// A previa: a grade da condicao antes do Gravar, sem escrever nada.
$banco = (new BancoFalso())
    ->quando('FROM T003', array(array('T003_C004_Id' => '3', 'T003_Data_Emissao' => '2026-12-04', 'T003_Valor_Total' => '100')))
    ->quando('FROM C004', array());
[$status, $previa] = pedirJson('ven', 'crm', 'consulta/parcelas', 'tipo=orcamento&id=40&condicao=' . rawurlencode('28/35/42'), permissoes: array(14), banco: $banco);
exigir($status === 200 && count($previa['parcelas'] ?? array()) === 3 && $banco->passos === array(), 'a previa monta tres parcelas sem gravar: ' . json_encode($previa));
exigir(($previa['parcelas'][0] ?? null) === array('numero' => '1', 'prazo' => '28', 'vencimento' => '01/01/2027', 'valor' => '33,34') && ($previa['prazoMedio'] ?? '') === '35', 'a previa segue a emissao e divide o total: ' . json_encode($previa));
$banco = (new BancoFalso())->quando('FROM T003', array(array('T003_C004_Id' => '9', 'T003_Data_Emissao' => '2026-12-04', 'T003_Valor_Total' => '100')));
[$status] = pedirJson('ven', 'crm', 'consulta/parcelas', 'tipo=orcamento&id=40&condicao=28', permissoes: array(14), banco: $banco);
exigir($status === 404, 'a previa de outra empresa nao sai: ' . $status);

// Anexos: a contagem é a do documento, o cliente entra só para leitura, abrir confere a Empresa.
$cabecalhoComCliente = array_merge($linhaT003, array('T003_D024_Id' => '8'));
$banco = (new BancoFalso())
    ->quando('FROM T003', array($cabecalhoComCliente))
    ->quando('FROM T005', array())
    ->quando('FROM T004', array())
    ->quando('FROM T188', array(
        array('id' => '3', 'descricao' => 'Contrato', 'nome' => 'contrato.pdf', 'quando' => '2026-12-04 10:00:00', 'quem' => 'ANA'),
    ))
    ->quando('FROM D087', array(
        array('id' => '9', 'descricao' => 'Cartao', 'nome' => 'cnpj.pdf', 'quando' => '2026-01-02 08:00:00', 'quem' => 'ANA'),
    ));
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
exigir($status === 200 && $documento['anexos'] === 1, 'a contagem e a dos anexos do documento: ' . json_encode($documento['anexos'] ?? null));
exigir(($documento['arquivos'][0]['descricao'] ?? '') === 'Contrato' && ($documento['arquivos'][0]['quem'] ?? '') === 'ANA', 'a lista mostra descricao, quem enviou e quando');
exigir(($documento['arquivos'][1]['somenteLeitura'] ?? false) === true && ($documento['arquivos'][1]['descricao'] ?? '') === 'Cartao', 'o anexo do cliente e so leitura');

$banco = (new BancoFalso())->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '3')));
[, $anexou] = pedirJson('ven', 'crm', 'comando/anexo', post: array('chave' => '40', 'descricao' => 'Contrato', 'nome' => 'contrato.pdf'), envio: true, permissoes: array(14), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($anexou['ok'] ?? false) === true && str_contains($sql, 'Contrato') && str_contains($sql, 'contrato.pdf') && str_contains($sql, ', 7, '), 'incluir grava descricao, arquivo e quem enviou: ' . $sql);

[, $recusa] = pedirJson('ven', 'crm', 'comando/anexo', post: array('origem' => 'cliente', 'chave' => '8', 'descricao' => 'x', 'nome' => 'a.pdf'), envio: true, permissoes: array(14), banco: new BancoFalso());
exigir(($recusa['ok'] ?? true) === false, 'anexo do cliente nao recebe inclusao: ' . json_encode($recusa));

$banco = (new BancoFalso())->quando('FROM T188', array(array('nome' => 'contrato.pdf', 'descricao' => 'Contrato', 'empresa' => '3')));
[$status, $arquivo] = pedirJson('ven', 'crm', 'consulta/arquivo', 'tipo=orcamento&id=3', permissoes: array(14), banco: $banco);
exigir($status === 200 && $arquivo['nome'] === 'contrato.pdf', 'abrir devolve o arquivo da empresa');
[$status] = pedirJson('ven', 'crm', 'consulta/arquivo', 'tipo=orcamento&id=3', permissoes: array(), banco: $banco);
exigir($status === 403, 'abrir exige a permissao');
$banco = (new BancoFalso())->quando('FROM T188', array(array('nome' => 'contrato.pdf', 'descricao' => 'Contrato', 'empresa' => '9')));
[$status] = pedirJson('ven', 'crm', 'consulta/arquivo', 'tipo=orcamento&id=3', permissoes: array(14), banco: $banco);
exigir($status === 404, 'arquivo de outra empresa nao abre');

$banco = (new BancoFalso())->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '9')));
[, $recusa, $banco] = pedirJson('ven', 'crm', 'comando/anexo', post: array('chave' => '40', 'descricao' => 'x', 'nome' => 'a.pdf'), envio: true, permissoes: array(14), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'outra empresa nao recebe anexo');

// Gerar o pedido (VEN001.php gerarPedido, 1896) e os bloqueios. Recusa não deixa linha.
$cabecalhoGerar = array(
    'T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_D024_Id' => '8', 'T003_D006_Id' => '5',
    'T003_C007_Id' => '7', 'T003_C007_Id_Vendedor_Interno' => '7',
    'T003_Ordem_Compra' => 'OC-1', 'T003_Observacao' => 'Galpao', 'T003_Flag_Acp' => '1',
    'T003_Flag_Status_Orcamento' => 'P', 'T003_Flag_Lista_Preco' => '1', 'T003_Valor_Frete' => '0',
    'T003_Valor_Total' => '100', 'T003_Valor_Total_Produtos' => '100', 'T003_Valor_Desconto' => '0',
    'T003_Valor_Total_Produtos_Sem_Desconto' => '100', 'T003_Flag_Frete' => '1',
    'T003_Validade_Proposta' => '07/12/2026', 'T003_Prazo_Entrega' => '10 DIAS', 'T003_Data_Emissao' => '2026-12-04',
    'D024_Flag_Pre_Cadastro' => 'N', 'D024_Flag_Transporta_Diferentes_UF' => 'S',
);
$itemGerar = array(
    'T004_Id' => '1', 'T004_Item' => '1', 'T004_Codigo_Produto' => 'M8', 'T004_Descricao_Produto' => 'Parafuso',
    'T004_Quantidade' => '2', 'T004_Quantidade_Confirmada' => '2',
    'T004_Valor_Preco_Unitario' => '50', 'T004_Valor_Preco_Tabela' => '50', 'T004_Valor_Total_Preco' => '100',
    'T004_Percentual_Desconto' => '0', 'T004_Valor_Desconto_Unitario' => '0', 'T004_Valor_Preco_Original' => '50',
    'T004_D009_Id' => '15', 'T004_D006_Id' => '5', 'T004_D005_Id' => '9', 'T004_Flag_Origem_Produto' => '0',
    'D009_Quantidade_Estoque_Liquido' => '10', 'D006_Flag_Estoque' => 'D', 'D001_Flag_Pre_Cadastro' => 'N',
    'T004_Valor_Custo_Unitario' => '0', 'T004_T219_Id' => '0',
);
$parcelaGerar = array(
    'T089_Numero_Parcela' => '1', 'T089_Prazos_Dias' => '28', 'T089_Data_Vencimento' => '2027-01-01',
    'T089_Valor_Parcela' => '100.00', 'T089_D027_Id' => '4', 'D027_D007_Id' => '0', 'D007_Flag_Ativo' => 'S', 'D027_Portador' => 'Boleto',
);
$anexoGerar = array(
    'T188_C007_Id' => '7', 'T188_Nome_Arquivo' => 'contrato.pdf', 'T188_Descricao' => 'Contrato', 'T188_Data_Hora_Upload' => '2026-12-04 10:00:00',
);
$bancoGerar = static function (array $cabecalho, array $itens, array $parcelas = array(), array $anexos = array(), string $id = '77'): BancoFalso {
    $parcelas = $parcelas === array() ? array() : $parcelas;
    return (new BancoFalso(array(), $id))
        ->quando('FROM T003', array($cabecalho))
        ->quando('FROM T004', $itens)
        ->quando('FROM T089', $parcelas)
        ->quando('FROM T188', $anexos);
};
$gerar = static function (array $post, BancoFalso $banco, array $hardness = array()) {
    return pedirJson('ven', 'crm', 'comando/gerar', post: $post, envio: true, permissoes: array(14), banco: $banco, usuario: 7, hardness: $hardness);
};
$recusouPedido = static function (array $resposta, BancoFalso $banco, string $trecho): void {
    $texto = (string) ($resposta['geral'] ?? '');
    // A conferência da alçada grava antes (GerarPedido, como o ven001); o pedido não.
    $passos = array_values(array_filter($banco->passos, static fn (string $sql): bool => !str_starts_with($sql, 'UPDATE T003 SET T003_Flag_Status_Liberacao')));
    exigir(($resposta['ok'] ?? true) === false && $passos === array() && str_contains($texto, $trecho), 'recusa sem pedido (' . $trecho . '): ' . json_encode($resposta) . implode("\n", $banco->passos));
};

[$status] = pedirJson('ven', 'crm', 'comando/gerar', post: array('chave' => '40'), envio: true, permissoes: array());
exigir($status === 403, 'sem a C029 14 nao gera');

$banco = $bancoGerar(array('T003_Flag_Status_Liberacao' => '1') + $cabecalhoGerar, array($itemGerar), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'aguarda a análise');
exigir($banco->passos === array(), 'na analise a alcada nao e conferida de novo: ' . implode("\n", $banco->passos));

// A alçada é conferida de novo no Gerar: desconto acima do limite grava 4 e recusa.
$banco = (new BancoFalso(array(), '77'))
    ->quando('AS original', array(array('original' => '100', 'praticado' => '80')))
    ->quando('FROM T003', array(array('T003_Flag_Status_Liberacao' => '0', 'produtos' => '100', 'total' => '100') + $cabecalhoGerar))
    ->quando('FROM T004', array($itemGerar))
    ->quando('FROM T089', array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'fora da alçada');
exigir(str_contains($recusa['geral'] ?? '', 'O desconto de 20,00% passa de 0,00%.') && count($banco->passos) === 1 && str_contains($banco->passos[0], "T003_Flag_Status_Liberacao = '4', T003_Flag_Alcada = 'D'"), 'grava o 4 com o motivo: ' . implode("\n", $banco->passos));
$banco = $bancoGerar(array('T003_Flag_Status_Liberacao' => '2') + $cabecalhoGerar, array($itemGerar), array($parcelaGerar));
[, $gerou] = $gerar(array('chave' => '40'), $banco);
exigir(($gerou['ok'] ?? false) === true, 'orcamento aprovado gera o pedido: ' . json_encode($gerou));

$banco = $bancoGerar($cabecalhoGerar, array($itemGerar), array($parcelaGerar), array($anexoGerar));
[, $gerou] = $gerar(array('chave' => '40'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gerou['ok'] ?? false) === true && ($gerou['chave'] ?? '') === '77', 'gerar devolve o pedido: ' . json_encode($gerou));
exigir(str_contains($sql, 'INSERT INTO T005') && str_contains($sql, 'T005_T003_Id') && str_contains($sql, '40') && str_contains($sql, 'T005_C004_Id') && str_contains($sql, 'T005_D024_Id'), 'o pedido liga o orcamento, a empresa e o cliente');
$insertT005 = (string) current(array_filter($banco->passos, static fn (string $p): bool => str_starts_with($p, 'INSERT INTO T005 ')));
exigir(str_contains($insertT005, 'T005_C007_Id_Embalagem') && preg_match("/T005_Prazo_Entrega.*SELECT T003_Id, '0', 'Pendente', NULL/", $insertT005) === 1, 'o pedido preenche a coluna obrigatoria sem padrao (modo estrito): ' . $insertT005);
exigir(str_ends_with($insertT005, 'FROM T003 LEFT JOIN T003A ON T003A_T003_Id = T003_Id WHERE T003_Id = 40 AND T003_C004_Id = 3') && !str_contains($insertT005, 'JOIN D024'), 'o cabecalho vem da T003, sem a D024 no INSERT (o gatilho da T005 grava nela): ' . $insertT005);
exigir(str_contains($insertT005, "IF(IFNULL(T003_Flag_Acp, '') IN ('', '0'), '6', T003_Flag_Acp)"), 'orcamento sem tipo de documento gera pedido NFe');
// O que o legado copia e a NF-e lê: destino (regra de CFOP), endereços, comissão, alçada liberada.
foreach (array('T005_Flag_Destino_Produto', 'T005_D148_Id_Entrega', 'T005_D148_Id_Cobranca', 'T005_Percentual_Comissao', 'T005_Liberou_Alcada_C007_Id', 'T005_C007_Id_Vendedor_Externo', 'T005_Ordem_Compra') as $coluna) {
    exigir(str_contains($insertT005, $coluna), 'o pedido copia ' . $coluna);
}
exigir(str_contains($sql, 'INSERT INTO T005A (T005A_T005_Id') && str_contains($sql, 'SELECT 77, IFNULL(T003A_Flag_Ratear_Frete_Custo'), 'o cabecalho estendido do pedido: ' . $sql);
exigir(str_contains($sql, 'INSERT INTO T006 (T006_T005_Id, T006_T004_Id') && str_contains($sql, 'SELECT 77, T004_Id') && str_contains($sql, 'FROM T004 LEFT JOIN T004A ON T004A_T004_Id = T004_Id LEFT JOIN D005 ON D005_Id = T004_D005_Id WHERE T004_Id = 1'), 'o item confirmado entra no pedido copiado da T004: ' . $sql);
// A alçada do legado divide pelo preço original (VEN002::calculaPercentualDescontoPedido): sem ele, Fatal no PHP 8.
exigir(str_contains($sql, 'IF(T004_Valor_Preco_Original > 0, T004_Valor_Preco_Original, T004_Valor_Preco_Sem_Desconto_Unitario)') && str_contains($sql, 'T006_Valor_Preco_Sem_Desconto_Unitario') && str_contains($sql, 'T006_Aliquota_ICMS'), 'o item leva o preco original e os impostos do orcamento');
exigir(str_contains($sql, 'INSERT INTO T006A (T006A_T006_Id') && str_contains($sql, 'WHERE T006_T005_Id = 77 AND T006_T004_Id = 1') && !str_contains($sql, 'JOIN D009 ON D009_Id = T004_D009_Id WHERE T004_Id'), 'o complemento do item, e a D009 fora do INSERT (o gatilho da T006 grava nela)');
$t090 = '';
foreach ($banco->passos as $passo) {
    if (str_contains($passo, 'INSERT INTO T090')) {
        $t090 = $passo;
    }
}
exigir(str_contains($t090, '28') && str_contains($t090, '100') && str_contains($t090, ', 4,'), 'com o total igual, portador, valor e prazo voltam: ' . $t090);
exigir(str_contains($sql, 'INSERT INTO T167') && str_contains($sql, 'contrato.pdf'), 'o anexo do orcamento e copiado com o arquivo');
exigir(str_contains($sql, 'Gerou Pedido') && str_contains($sql, ', 7,'), 'o historico grava a geracao com o usuario atual');
exigir(str_contains($sql, "T003_Flag_Perdido = 'F'") && str_contains($sql, "T003_Flag_Status_Orcamento = 'F'"), 'o orcamento fecha e a situacao vai a Finalizado');
exigir(in_array('COMMIT', $banco->passos, true) && !in_array('ROLLBACK', $banco->passos, true), 'o caminho feliz confirma');

$banco = (new BancoFalso())->quando('FROM T005', array(array(
    'T005_Id' => '9', 'T005_T003_Id' => '40', 'T005_Nome_Status' => 'Pendente', 'T005_Data_Emissao' => '2026-12-04',
    'D024_Nome_Fantasia' => 'ACME', 'T005_Valor_Total' => '100',
)));
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=pedido&id=9', permissoes: array(14), banco: $banco);
exigir($status === 200 && ($documento['vinculos'][0]['tipo'] ?? '') === 'orcamento' && ($documento['vinculos'][0]['id'] ?? '') === '40', 'o pedido aponta o orcamento: ' . json_encode($documento['vinculos'] ?? null));

$banco = $bancoGerar($cabecalhoGerar, array($itemGerar), array($parcelaGerar), array($anexoGerar));
$banco->recusar[] = 'INSERT INTO T006';
[, $recusa] = $gerar(array('chave' => '40'), $banco);
exigir(($recusa['ok'] ?? true) === false && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'falha no meio desfaz: ' . implode(' | ', $banco->passos));
exigir(!str_contains(implode("\n", $banco->passos), 'INSERT INTO T090'), 'falha no meio nao deixa parcela');

$banco = (new BancoFalso())
    ->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_Data_Emissao' => '2026-12-04', 'T003_Valor_Total_Produtos' => '0', 'T003_Valor_Frete' => '0')))
    ->quando('FROM T005', array(array('T005_Id' => '9', 'T005_Flag_Status' => '0')))
    ->quando('FROM D024', $clientePronto);
[, $recusa] = $gravar(array('chave' => '40', 'cliente' => '8', 'observacao' => 'muda'), $banco);
exigir(($recusa['geral'] ?? '') === 'Este orçamento já gerou pedido.' && $banco->passos === array(), 'orcamento com pedido recusa: ' . json_encode($recusa));

$banco = (new BancoFalso())
    ->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_Data_Emissao' => '2026-12-04', 'T003_Valor_Total_Produtos' => '0', 'T003_Valor_Frete' => '0')))
    ->quando('FROM T005', array(array('T005_Id' => '9', 'T005_Flag_Status' => '8')))
    ->quando('FROM D024', $clientePronto);
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '8', 'observacao' => 'segue'), $banco);
exigir(($gravou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'segue'), 'pedido cancelado nao trava o orcamento: ' . json_encode($gravou));

$banco = $bancoItens($produto, array(array(
    'T004_Id' => '1', 'T004_Item' => '1', 'T004_Quantidade' => '1', 'T004_Valor_Preco_Tabela' => '9', 'T004_Valor_Preco_Unitario' => '9', 'T004_Valor_Total_Preco' => '9',
)))->quando('FROM T006', array(array('T006_Id' => '3', 'T005_Flag_Status' => '0')));
[, $recusa] = $item(array('acao' => 'alterar', 'chave' => '40', 'item' => '1', 'quantidade' => '1', 'preco' => '9', 'descricao' => 'Parafuso'), $banco);
exigir(($recusa['geral'] ?? '') === 'Este item já gerou pedido.' && $banco->passos === array(), 'item que gerou pedido recusa alteracao: ' . json_encode($recusa));
$banco = $bancoItens($produto, array(array(
    'T004_Id' => '1', 'T004_Item' => '1', 'T004_Quantidade' => '1', 'T004_Valor_Preco_Tabela' => '9', 'T004_Valor_Preco_Unitario' => '9', 'T004_Valor_Total_Preco' => '9',
)))->quando('FROM T006', array(array('T006_Id' => '3', 'T005_Flag_Status' => '0')));
[, $recusa] = $item(array('acao' => 'remover', 'chave' => '40', 'item' => '1'), $banco);
exigir(($recusa['geral'] ?? '') === 'Este item já gerou pedido.' && $banco->passos === array(), 'item que gerou pedido recusa exclusao: ' . json_encode($recusa));

$banco = $bancoItens($produto, array(array(
    'T004_Id' => '1', 'T004_Item' => '1', 'T004_Quantidade' => '1', 'T004_Valor_Preco_Tabela' => '9', 'T004_Valor_Preco_Unitario' => '9', 'T004_Valor_Total_Preco' => '9',
)))->quando('FROM T006', array(array('T006_Id' => '3', 'T005_Flag_Status' => '8')));
[, $apagou] = $item(array('acao' => 'remover', 'chave' => '40', 'item' => '1'), $banco);
exigir(($apagou['ok'] ?? false) === true, 'pedido cancelado nao trava o item: ' . json_encode($apagou));

// Confirmar os itens marcados: a quantidade confirmada vira a do item (ou zero), só no orçamento da empresa.
$banco = $bancoItens($produto, array());
[, $confirmou] = $item(array('acao' => 'confirmar', 'chave' => '40', 'itens' => '1,2,x', 'valor' => 'S'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($confirmou['ok'] ?? false) === true && str_contains($sql, 'SET T004_Quantidade_Confirmada = T004_Quantidade WHERE T004_T003_Id = 40 AND T004_Id IN (1, 2)'), 'confirma os marcados: ' . $sql);
exigir(str_contains($sql, 'T004A_Quantidade_Comercial_Confirmada = T004A_Quantidade_Comercial') && str_contains($sql, 'COMMIT'), 'a quantidade comercial acompanha');
$banco = $bancoItens($produto, array());
$item(array('acao' => 'confirmar', 'chave' => '40', 'itens' => '2', 'valor' => 'N'), $banco);
exigir(str_contains(implode("\n", $banco->passos), 'SET T004_Quantidade_Confirmada = 0 WHERE T004_T003_Id = 40 AND T004_Id IN (2)'), 'tira a confirmacao');
$banco = $bancoItens($produto, array());
[, $recusa] = $item(array('acao' => 'confirmar', 'chave' => '40', 'itens' => ''), $banco);
exigir(($recusa['geral'] ?? '') === 'Marque ao menos um item.' && $banco->passos === array(), 'sem marcados nao grava');

$jaPedido = $itemGerar;
$jaPedido['T006_Id'] = '5';
$banco = $bancoGerar($cabecalhoGerar, array($jaPedido), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
exigir(($recusa['geral'] ?? '') === 'Nenhum item confirmado para gerar o pedido. Marque os itens na grade e clique em Confirmar.' && count($banco->passos) === 1, 'repetir nao duplica a linha que ja virou pedido: ' . json_encode($recusa));
exigir(str_contains($banco->ultima('FROM T004'), 'T006_T004_Id IS NULL') && str_contains($banco->ultima('FROM T004'), "T005_Flag_Status = '8'"), 'a leitura so pega item sem pedido ou com pedido cancelado');

$cancelado = $itemGerar;
$cancelado['T006_Id'] = '5';
$cancelado['T005_Flag_Status'] = '8';
$banco = $bancoGerar($cabecalhoGerar, array($cancelado), array($parcelaGerar));
[, $deNovo] = $gerar(array('chave' => '40'), $banco);
exigir(($deNovo['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'INSERT INTO T005'), 'pedido cancelado nao impede gerar de novo: ' . json_encode($deNovo));

$bruto = $itemGerar;
$bruto['T004_Valor_Preco_Original_Bruto'] = '50';
$bruto['T004_Percentual_Desconto_Bruto'] = '0';
$bruto['T004_Valor_Preco_Bruto'] = '50';
$banco = $bancoGerar($cabecalhoGerar, array($bruto), array($parcelaGerar));
[, $gerouBruto] = $gerar(array('chave' => '40'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gerouBruto['ok'] ?? false) === true && str_contains($sql, 'T006_Valor_Preco_Bruto') && str_contains($sql, 'T006_Valor_Preco_Original_Bruto'), 'gerar copia o preco bruto do item: ' . $sql);

$banco = $bancoGerar(array_merge($cabecalhoGerar, array('T003_C004_Id' => '9')), array($itemGerar), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'outra empresa nao gera');

$semSaldo = $itemGerar;
$semSaldo['T004_Quantidade_Confirmada'] = '5';
$semSaldo['D009_Quantidade_Estoque_Liquido'] = '1';
$banco = $bancoGerar($cabecalhoGerar, array($semSaldo), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'sem estoque suficiente');

$banco = $bancoGerar($cabecalhoGerar, array($semSaldo), array($parcelaGerar));
[, $gerou] = $gerar(array('chave' => '40'), $banco, array('C031' => array('permitirVendaSemEstoque' => 'S')));
exigir(($gerou['ok'] ?? false) === true, 'a empresa que permite vender sem estoque gera: ' . json_encode($gerou));

$parcelaCurta = $parcelaGerar;
$parcelaCurta['T089_Valor_Parcela'] = '10.00';
$banco = $bancoGerar($cabecalhoGerar, array($itemGerar), array($parcelaCurta));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'não confere com o total');

$cupom = $cabecalhoGerar;
$cupom['T003_Flag_Acp'] = '4';
$cupom['T003_D027_Id'] = '4';
$banco = $bancoGerar($cupom, array($itemGerar), array($parcelaCurta));
[, $gerou] = $gerar(array('chave' => '40'), $banco);
$t090 = '';
foreach ($banco->passos as $passo) {
    if (str_contains($passo, 'INSERT INTO T090')) {
        $t090 = $passo;
    }
}
exigir(($gerou['ok'] ?? false) === true && str_contains($t090, '100.00') && !str_contains($t090, '10.00') && str_contains($t090, ', 4,'), 'cupom fiscal gera mesmo com a soma diferente, refaz o valor e leva o portador: ' . $t090);

$portador = $parcelaGerar;
$portador['D027_D007_Id'] = '3';
$portador['D007_Flag_Ativo'] = 'N';
$portador['D027_Portador'] = 'Itau';
$banco = $bancoGerar($cabecalhoGerar, array($itemGerar), array($portador));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'Itau');

$semCfop = $itemGerar;
$semCfop['T004_D006_Id'] = '0';
$banco = $bancoGerar($cabecalhoGerar, array($semCfop), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'CFOP');

$semNcm = $itemGerar;
$semNcm['T004_D005_Id'] = '0';
$banco = $bancoGerar($cabecalhoGerar, array($semNcm), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'NCM');

$origem = $itemGerar;
$origem['T004_Flag_Origem_Produto'] = '9';
$banco = $bancoGerar($cabecalhoGerar, array($origem), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'origem');

$preProduto = $itemGerar;
$preProduto['D001_Flag_Pre_Cadastro'] = 'S';
$banco = $bancoGerar($cabecalhoGerar, array($preProduto), array($parcelaGerar));
[, $gerou] = $gerar(array('chave' => '40'), $banco);
exigir(($gerou['ok'] ?? false) === true, 'pre-cadastro de produto com a chave ausente entra: ' . json_encode($gerou));
$banco = $bancoGerar($cabecalhoGerar, array($preProduto), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco, array('C031' => array('permitePedidoProdutoPreCadastro' => 'N')));
$recusouPedido($recusa, $banco, 'PRÉ-CADASTRO');

$preCliente = $cabecalhoGerar;
$preCliente['D024_Flag_Pre_Cadastro'] = 'S';
$banco = $bancoGerar($preCliente, array($itemGerar), array($parcelaGerar));
[, $gerou] = $gerar(array('chave' => '40'), $banco);
exigir(($gerou['ok'] ?? false) === true, 'pre-cadastro de cliente com a chave ausente gera');
$banco = $bancoGerar($preCliente, array($itemGerar), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco, array('C031' => array('permitePedidoClientePreCadastro' => 'N')));
$recusouPedido($recusa, $banco, 'PRÉ-CADASTRO');

$uf = $cabecalhoGerar;
$uf['D024_Flag_Transporta_Diferentes_UF'] = 'N';
$banco = (new BancoFalso())
    ->quando('UFFaturamento', array(array('faturamento' => 'SP', 'entrega' => 'RJ')))
    ->quando('FROM T003', array($uf))
    ->quando('FROM T004', array($itemGerar))
    ->quando('FROM T089', array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco, array('C031' => array('permiteTransportarDiferentesUF' => 'N')));
$recusouPedido($recusa, $banco, 'UF SP');
$banco = $bancoGerar($uf, array($itemGerar), array($parcelaGerar));
[, $gerou] = $gerar(array('chave' => '40'), $banco);
exigir(($gerou['ok'] ?? false) === true, 'uf diferente com a chave ausente gera');

$desconto = $itemGerar;
$desconto['T004_Valor_Desconto_Unitario'] = '1';
$desconto['T004_Percentual_Desconto'] = '0';
$desconto['T004_Valor_Total_Preco'] = '90';
$banco = $bancoGerar($cabecalhoGerar, array($desconto), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco);
$recusouPedido($recusa, $banco, 'inconsistência');

$pulado = $itemGerar;
$pulado['D001_Flag_Pre_Cadastro'] = 'S';
$pulado['T004_Valor_Custo_Unitario'] = '10';
$banco = $bancoGerar($cabecalhoGerar, array($pulado), array($parcelaGerar));
[, $recusa] = $gerar(array('chave' => '40'), $banco, array('C031' => array('permitePedidoProdutoPreCadastro' => 'N')));
exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['geral'] ?? ''), 'pré-cadastro') && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'pedido sem item de produto e desfeito: ' . json_encode($recusa) . implode(' | ', $banco->passos));

// Pedir aprovação (VEN001.php enviarParaAnalise, 7821). Não grava a decisão.
$banco = (new BancoFalso())->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '3')));
[, $aprovou] = pedirJson('ven', 'crm', 'comando/aprovar', post: array('chave' => '40'), envio: true, permissoes: array(14), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($aprovou['ok'] ?? false) === true && str_contains($sql, "T003_Flag_Status_Orcamento = 'L'") && str_contains($sql, "T003_Flag_Status_Liberacao = '1'"), 'aprovacao grava Analise e a liberacao aguardando: ' . $sql);
exigir(str_contains($sql, 'Pediu aprovação') && str_contains($sql, 'T003:40') && substr_count($sql, 'INSERT INTO') === 1, 'o historico ganha o pedido e nao nasce fila: ' . $sql);

$banco = (new BancoFalso())->quando('FROM T003', array(array('T003_Id' => '40', 'T003_C004_Id' => '9')));
[, $recusa] = pedirJson('ven', 'crm', 'comando/aprovar', post: array('chave' => '40'), envio: true, permissoes: array(14), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'outra empresa nao pede aprovacao');

$banco = (new BancoFalso())
    ->quando('FROM T003', array($linhaT003))
    ->quando('FROM T005', array())
    ->quando('FROM T004', array())
    ->quando('FROM T178', array(
        array('quando' => '2026-12-05 09:00:00', 'quem' => 'ANA', 'texto' => 'Pediu aprovação'),
        array('quando' => '2026-12-04 08:00:00', 'quem' => 'ANA', 'texto' => 'Incluiu'),
    ));
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
exigir($status === 200 && ($documento['historico'][0]['texto'] ?? '') === 'Pediu aprovação', 'o historico lista o pedido de aprovacao: ' . json_encode($documento['historico'] ?? null));
exigir(str_contains($banco->ultima('FROM T178'), 'ORDER BY T178_Id DESC'), 'o mais recente sai primeiro');
exigir(($documento['historico'][0]['avatar'] ?? null) === '' && !array_key_exists('usuario', $documento['historico'][0]), 'sem armazenador, o ponto sai sem foto e o id de quem fez nao vaza: ' . json_encode($documento['historico'][0] ?? null));

// A aprovação do VEN005 não escreve na T178: a decisão vem da T003, na ordem da data.
$banco = (new BancoFalso())
    ->quando('FROM T003', array(array_merge($linhaT003, array(
        'T003_Flag_Status_Orcamento' => 'A', 'T003_Flag_Status_Liberacao' => '2',
        'T003_Liberou_Alcada_Data' => '2026-12-05 10:00:00', 'T003_Liberou_Alcada_C007_Id' => '5', 'Liberou' => 'JHON',
    ))))
    ->quando('FROM T005', array())
    ->quando('FROM T004', array())
    ->quando('FROM T178', array(
        array('quando' => '2026-12-06 10:00:00', 'quem' => 'ANA', 'texto' => '- Obrigatório análise de crédito para o portador 3 - Cliente possui limite de crédito insuficiente. Valor pedido R$ 633,68 Saldo R$ -633,68. - Primeira venda para este cliente'),
        array('quando' => '2026-12-06 09:30:00', 'quem' => 'ANA', 'texto' => 'Faturou Pedido'),
        array('quando' => '2026-12-06 09:00:00', 'quem' => 'ANA', 'texto' => 'Gerou o <b>pedido</b> &amp; seguiu'),
        array('quando' => '2026-12-05 11:00:00', 'quem' => 'ANA', 'texto' => 'Motivo não caiu na liberação (Alçadas): <br /><br />A forma de pagamento se enquadra em 4 parcela(s). REGRAS: DE R$ 0,01 ATÉ 5.000,00'),
        array('quando' => '2026-12-05 09:00:00', 'quem' => 'ANA', 'texto' => 'Pediu aprovação'),
    ));
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
$textos = array_map(static fn (array $e): string => $e['quem'] . ': ' . $e['texto'], $documento['historico'] ?? array());
exigir($textos === array('ANA: Enviado para análise de crédito: cliente possui limite de crédito insuficiente. Valor pedido R$ 633,68 Saldo R$ -633,68; primeira venda para este cliente.', 'ANA: Liberou para expedição', 'ANA: Gerou o pedido & seguiu', 'ANA: Dentro da alçada', 'JHON: Aprovou na análise comercial', 'ANA: Pediu aprovação'), 'a aprovacao entra no historico entre as linhas da T178, sem HTML, e a conferencia da alcada resumida: ' . json_encode($textos));
exigir(count(array_filter($banco->consultas, static fn (string $sql): bool => str_contains($sql, 'FROM T003') && str_contains($sql, 'Liberou.C007_Primeiro_Nome'))) > 0, 'a consulta traz quem aprovou');

$banco = (new BancoFalso())
    ->quando('FROM T003', array(array_merge($linhaT003, array('T003_Flag_Status_Orcamento' => 'A'))))
    ->quando('FROM T005', array())
    ->quando('FROM T004', array());
[$status, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco);
exigir($status === 200 && $documento['status'] === 'Aprovado' && $documento['alcada'] === '', 'aprovado e lido da base, sem observacao de alcada');

// Pedido Pendente: grava o que a janela mostra. Fora de Pendente, a razão e nada muda.
$pedidoPendente = array(
    'T005_Id' => '9', 'T005_C004_Id' => '3', 'T005_Flag_Status' => '0', 'T005_Nome_Status' => 'Pendente',
    'T005_Valor_Frete' => '0', 'T005_Valor_Total_Produtos' => '100', 'T005_Flag_ACP' => '1',
);
$banco = (new BancoFalso())->quando('FROM T005', array($pedidoPendente));
[, $gravou] = $gravar(array('tipo' => 'pedido', 'chave' => '9', 'observacao' => 'Nova', 'ordemCompra' => 'OC-2', 'frete' => '0', 'validade' => '07/12/2026', 'prazoEntrega' => '20/12/2026'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'Nova') && str_contains($sql, 'OC-2') && str_contains($sql, "T005_Prazo_Entrega = '2026-12-20'"), 'pedido pendente grava o cabecalho: ' . $sql);
exigir(!str_contains($sql, 'T005_Flag_ACP') && !str_contains($sql, 'T005_Flag_Status') && !str_contains($sql, 'T005_C007_Id') && !str_contains($sql, 'T005_Nome_Status'), 'o que a janela nao mostra fica como a geracao gravou: ' . $sql);

$banco = (new BancoFalso())->quando('FROM T005', array(array_merge($pedidoPendente, array('T005_Flag_Status' => '2', 'T005_Nome_Status' => 'Faturado'))));
[, $recusa] = $gravar(array('tipo' => 'pedido', 'chave' => '9', 'observacao' => 'Nova', 'frete' => '0'), $banco);
exigir(($recusa['geral'] ?? '') === 'Este pedido já foi liberado para a expedição ou está cancelado.' && $banco->passos === array(), 'pedido fora de pendente recusa gravar: ' . json_encode($recusa));

$banco = (new BancoFalso())
    ->quando('retornaCFOP', $regraCfop)
    ->quando('FROM T005', array(array_merge($pedidoPendente, array('T005_D024_Id' => '8'))))
    ->quando('FROM D009', $produto)
    ->quando('FROM T006', array());
[, $gravou] = $item(array('tipo' => 'pedido', 'acao' => 'incluir', 'chave' => '9', 'produto' => '15', 'quantidade' => '2', 'preco' => '9'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T006_Quantidade') && str_contains($sql, '2.000') && str_contains($sql, 'T005_Valor_Total_Produtos') && str_contains($sql, '18.00'), 'incluir item no pedido recalcula a linha e os totais: ' . $sql);
exigir(str_contains($sql, 'T006_D037_Id') && str_contains($sql, 'T006_D005_Id') && str_contains($sql, 'T006_Flag_Origem_Produto') && str_contains($sql, 'T006_Quantidade_Estoque'), 'o item do pedido leva unidade, NCM, origem e o estoque que o faturar confere: ' . $sql);
$banco = (new BancoFalso())
    ->quando('retornaCFOP', $regraCfop)
    ->quando('FROM T005', array(array_merge($pedidoPendente, array('T005_D024_Id' => '8'))))
    ->quando('FROM D009', $produto)
    ->quando('FROM T006', array());
[, $gravou] = $item(array('tipo' => 'pedido', 'acao' => 'incluir', 'chave' => '9', 'produto' => '15', 'quantidade' => '2', 'preco' => '9'), $banco, array('C031' => array('precopadraoVendaProduto' => 'bruto')));
exigir(($gravou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'T006_Valor_Preco_Bruto'), 'incluir item no pedido grava o preco bruto: ' . implode("\n", $banco->passos));

$banco = (new BancoFalso())
    ->quando('FROM T005', array($pedidoPendente))
    ->quando('FROM T006', array(
        array('T006_Id' => '1', 'T006_Item' => '1', 'T006_Quantidade' => '2', 'T006_Valor_Preco_Tabela' => '10', 'T006_Valor_Preco_Unitario' => '9', 'T006_Valor_Total_Preco' => '18'),
        array('T006_Id' => '2', 'T006_Item' => '2', 'T006_Quantidade' => '1', 'T006_Valor_Preco_Tabela' => '5', 'T006_Valor_Preco_Unitario' => '5', 'T006_Valor_Total_Preco' => '5'),
    ));
[, $alterou] = $item(array('tipo' => 'pedido', 'acao' => 'alterar', 'chave' => '9', 'item' => '2', 'quantidade' => '3', 'preco' => '4', 'descricao' => 'Parafuso'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($alterou['ok'] ?? false) === true && str_contains($sql, '3.000') && str_contains($sql, '12.00'), 'alterar item no pedido recalcula a linha e os totais: ' . $sql);

$banco = (new BancoFalso())
    ->quando('FROM T005', array($pedidoPendente))
    ->quando('FROM T006', array(
        array('T006_Id' => '1', 'T006_Item' => '1', 'T006_Quantidade' => '2', 'T006_Valor_Preco_Tabela' => '10', 'T006_Valor_Preco_Unitario' => '9', 'T006_Valor_Total_Preco' => '18'),
        array('T006_Id' => '2', 'T006_Item' => '2', 'T006_Quantidade' => '1', 'T006_Valor_Preco_Tabela' => '5', 'T006_Valor_Preco_Unitario' => '5', 'T006_Valor_Total_Preco' => '5'),
    ));
[, $apagou] = $item(array('tipo' => 'pedido', 'acao' => 'remover', 'chave' => '9', 'item' => '1'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($apagou['ok'] ?? false) === true && str_contains($sql, 'DELETE FROM T006') && str_contains($sql, '5.00') && str_contains($sql, 'T006_Item = 1') && str_contains($sql, 'T006_Id = 2'), 'remover item no pedido renumera e recalcula o total: ' . $sql);

$banco = (new BancoFalso())->quando('FROM T005', array(array_merge($pedidoPendente, array('T005_Flag_Status' => '2', 'T005_Nome_Status' => 'Faturado'))));
[, $recusa] = $item(array('tipo' => 'pedido', 'acao' => 'incluir', 'chave' => '9', 'produto' => '15', 'quantidade' => '1', 'preco' => '9'), $banco);
exigir(($recusa['geral'] ?? '') === 'Este pedido já foi liberado para a expedição ou está cancelado.' && $banco->passos === array(), 'pedido fora de pendente recusa incluir: ' . json_encode($recusa));
$banco = (new BancoFalso())->quando('FROM T005', array(array_merge($pedidoPendente, array('T005_Flag_Status' => '2', 'T005_Nome_Status' => 'Faturado'))));
[, $recusa] = $parcela(array('tipo' => 'pedido', 'chave' => '9', 'numero' => '1', 'valor' => '1'), $banco);
exigir(($recusa['geral'] ?? '') === 'Este pedido já foi liberado para a expedição ou está cancelado.' && $banco->passos === array(), 'pedido fora de pendente recusa a parcela: ' . json_encode($recusa));

$banco = (new BancoFalso())->quando('FROM D024', array(
    array('D024_Id' => '8', 'D024_C004_Id' => '3', 'D024_Nome_Fantasia' => 'ACME', 'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S'),
    array('D024_Id' => '9', 'D024_C004_Id' => '9', 'D024_Nome_Fantasia' => 'OUTRA', 'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S'),
));
[$status, $busca] = pedirJson('ven', 'crm', 'consulta/clientes', 'q=a', permissoes: array(14), banco: $banco, hardness: array('C031' => array('separarClientePorEmpresa' => 'S')));
exigir($status === 200 && ($busca['opcoes'][0]['valor'] ?? '') === '8' && count($busca['opcoes']) === 1, 'a procura de cliente fica na empresa: ' . json_encode($busca));
exigir(str_contains($banco->ultima('FROM D024'), 'LIMIT 20'), 'a procura de cliente devolve no maximo vinte');
[$status, $vazia] = pedirJson('ven', 'crm', 'consulta/clientes', 'q=', permissoes: array(14), banco: new BancoFalso());
exigir($status === 200 && $vazia['opcoes'] === array(), 'procura de cliente vazia nao lista o cadastro');

$banco = (new BancoFalso())->quando('FROM D022', array(
    array('D022_Id' => '2', 'D022_Nome_Empresa' => 'Rapida', 'D022A_Flag_Ativo' => 'S'),
    array('D022_Id' => '3', 'D022_Nome_Empresa' => 'Parada', 'D022A_Flag_Ativo' => 'N'),
));
[$status, $busca] = pedirJson('ven', 'crm', 'consulta/transportadoras', 'q=rap', permissoes: array(14), banco: $banco);
exigir($status === 200 && count($busca['opcoes']) === 1 && $busca['opcoes'][0]['rotulo'] === 'Rapida', 'a procura de transportadora ignora a inativa: ' . json_encode($busca));
exigir(str_contains($banco->ultima('FROM D022'), 'LIMIT 20') && str_contains($banco->ultima('FROM D022'), 'rap'), 'o fragmento vai na busca, no maximo vinte');
[$status, $vazia] = pedirJson('ven', 'crm', 'consulta/transportadoras', 'q=', permissoes: array(14), banco: new BancoFalso());
exigir($status === 200 && $vazia['opcoes'] === array(), 'procura de transportadora vazia nao lista');

// Sem regra, o item nao grava e a mensagem cita o produto. O CFOP do cliente nao entra no lugar.
$banco = (new BancoFalso())
    ->quando('retornaCFOP', array())
    ->quando('FROM D009', $produto)
    ->quando('FROM T003', array(array_merge($orcamentoAberto[0], array('D024_D006_Id' => '99'))));
[, $recusa] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '9'), $banco);
exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['geral'] ?? ''), 'Parafuso ficou sem CFOP') && $banco->passos === array(), 'item sem CFOP recusa e cita o produto: ' . json_encode($recusa));

$aberto = array(
    'T003_Id' => '40', 'T003_C004_Id' => '3', 'T003_D024_Id' => '8', 'T003_Data_Emissao' => '2026-12-04',
    'T003_Valor_Total_Produtos' => '100', 'T003_Valor_Frete' => '10.00', 'T003_Flag_Frete' => '0',
    'T003_D022_Id' => '2', 'T003_D036_Id' => '3', 'T003_D027_Id' => '4',
);
$outroCliente = array(array(
    'D024_Id' => '12', 'D024_Nome_Fantasia' => 'BETA', 'D024_Nome_Empresa' => 'BETA LTDA',
    'D024_Flag_Lista_Preco' => '2', 'D024_Flag_Contribuinte' => '1', 'D024_C004_Id' => '3',
    'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S', 'D024_D027_Id' => '6', 'D024_D022_Id' => '3', 'D024_D006_Id' => '99',
));
$itemTrocado = array(array(
    'id' => '1', 'produto' => '15', 'descricao' => 'Parafuso',
    'T004_Valor_Preco_Unitario' => '9.00', 'T004_Valor_Preco_Tabela' => '10.00',
));
$banco = (new BancoFalso())
    ->quando('retornaCFOP', array(array('D006_Id' => '7', 'D006_Codigo_CFOP' => '6102')))
    ->quando('FROM T003', array($aberto))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $outroCliente)
    ->quando('FROM T004', $itemTrocado)
    ->quando('FROM D022', array(array('D022_Id' => '3', 'D022_Nome_Empresa' => 'Beta Log')));
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '12', 'fretePorConta' => '0', 'frete' => '10'), $banco);
$sql = implode("\n", $banco->passos);
$itemSql = '';
foreach ($banco->passos as $passo) {
    if (str_contains($passo, 'UPDATE T004')) {
        $itemSql = $passo;
    }
}
exigir(($gravou['ok'] ?? false) === true && str_contains($itemSql, 'T004_D006_Id = 7') && !str_contains($itemSql, 'T004_Valor_Preco'), 'trocar o cliente recalcula o CFOP e deixa o preco digitado: ' . $itemSql);
exigir(str_contains($sql, 'T003_D027_Id = 6') && str_contains($sql, 'T003_D022_Id = 3') && str_contains($sql, "T003_Flag_Lista_Preco") && str_contains($sql, "'2'"), 'portador, transportadora e lista seguem o cliente novo: ' . $sql);
exigir(!str_contains($sql, '99'), 'o CFOP do cliente nao substitui a regra: ' . $sql);

$banco = (new BancoFalso())
    ->quando('retornaCFOP', array())
    ->quando('FROM T003', array($aberto))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $outroCliente)
    ->quando('FROM T004', $itemTrocado);
[, $recusa] = $gravar(array('chave' => '40', 'cliente' => '12', 'fretePorConta' => '0', 'frete' => '10'), $banco);
exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['geral'] ?? ''), 'Parafuso ficou sem CFOP') && $banco->passos === array(), 'troca sem CFOP nao grava nada: ' . json_encode($recusa));

$comFrete = array_merge($aberto, array('T003_D024_Id' => '8'));
$banco = (new BancoFalso())
    ->quando('FROM T003', array($comFrete))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clientePronto);
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '8', 'fretePorConta' => '9', 'frete' => '15', 'transportadora' => '2', 'tipoTransporte' => '3'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, '0.00') && str_contains($sql, 'T003_D022_Id = NULL') && str_contains($sql, 'T003_D036_Id = NULL'), 'opcao 9 zera o valor e limpa transportadora e tipo: ' . $sql);

$banco = (new BancoFalso())
    ->quando('FROM T003', array(array_merge($aberto, array('T003_Valor_Frete' => '0.00', 'T003_D027_Id' => '4'))))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clientePronto)
    ->quando('FROM T089', array(array('prazo' => '28'), array('prazo' => '35')));
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '8', 'fretePorConta' => '0', 'frete' => '30'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'INSERT INTO T089') && str_contains($sql, '65.00') && str_contains($sql, ', 4,'), 'frete novo refaz as parcelas no total e com o portador do documento: ' . $sql);

$banco = (new BancoFalso())
    ->quando('FROM T003', array($aberto))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clientePronto);
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '8', 'portador' => '6'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T003_D027_Id = 6') && str_contains($sql, 'UPDATE T089 SET T089_D027_Id = 6') && !str_contains($sql, 'INSERT INTO T089'), 'trocar o portador alcanca as parcelas sem refazer o valor: ' . $sql);

$clienteComPortador = array(array_merge($clientePronto[0], array('D024_D027_Id' => '4')));
$banco = (new BancoFalso())
    ->quando('FROM T003', array(array_merge($aberto, array('T003_D027_Id' => '9'))))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clienteComPortador);
[, $gravou] = pedirJson('ven', 'crm', 'comando/gravar', post: array('chave' => '40', 'cliente' => '8', 'portador' => '6'), envio: true, permissoes: array(14), banco: $banco, usuario: 7, hardness: array('C031' => array('desabilitarEdicaoPortador' => 'S'), 'nivelAlcada' => 1));
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T003_D027_Id = 4') && !str_contains($sql, 'T003_D027_Id = 6'), 'com a trava e alcada diferente de 4 o portador do cliente prevalece: ' . $sql);

$banco = (new BancoFalso(array(), '41'))
    ->quando('FROM D024', array(array_merge($clientePronto[0], array('D024_D027_Id' => ''))))
    ->quando('FROM T005', array());
[, $gravou] = pedirJson('ven', 'crm', 'comando/gravar', post: array('cliente' => '8'), envio: true, permissoes: array(14), banco: $banco, usuario: 7, hardness: array('C031' => array('D027portadorEmpresa' => '6')));
exigir(($gravou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'T003_D027_Id') && str_contains(implode("\n", $banco->passos), '6'), 'sem portador no cliente nasce o da empresa: ' . implode("\n", $banco->passos));

$pedidoAberto = array_merge($pedidoPendente, array(
    'T005_D024_Id' => '8', 'T005_Flag_Frete' => '0', 'T005_Valor_Frete' => '0', 'T005_D027_Id' => '4', 'T005_Data_Emissao' => '2026-12-04',
));
$banco = (new BancoFalso())
    ->quando('retornaCFOP', array(array('D006_Id' => '7')))
    ->quando('FROM T005', array($pedidoAberto))
    ->quando('FROM D024', $outroCliente)
    ->quando('FROM T006', $itemTrocado)
    ->quando('FROM D022', array(array('D022_Nome_Empresa' => 'Beta Log')));
[, $gravou] = $gravar(array('tipo' => 'pedido', 'chave' => '9', 'cliente' => '12', 'fretePorConta' => '0', 'frete' => '0', 'observacao' => 'Nova'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T005_D024_Id = 12') && str_contains($sql, 'T006_D006_Id = 7') && str_contains($sql, 'T005_D027_Id = 6'), 'pedido pendente troca o cliente no mesmo gravar: ' . $sql);

// Frete inválido volta no campo, não no aviso geral. Vale no orçamento e no pedido pendente.
$bancoFrete = static fn (array $documento): BancoFalso => (new BancoFalso())
    ->quando('FROM T003', array($documento))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clientePronto);
$banco = $bancoFrete($aberto);
[, $recusa] = $gravar(array('chave' => '40', 'cliente' => '8', 'fretePorConta' => '7', 'frete' => '10'), $banco);
exigir(($recusa['erros']['fretePorConta'] ?? '') === 'Selecione um valor.' && !isset($recusa['geral']) && $banco->passos === array(), 'opcao de frete que nao existe fica no campo: ' . json_encode($recusa));
$banco = $bancoFrete($aberto);
[, $recusa] = $gravar(array('chave' => '40', 'cliente' => '8', 'fretePorConta' => '0', 'frete' => 'dez'), $banco);
exigir(($recusa['erros']['frete'] ?? '') === 'Tem que ser um número.' && !isset($recusa['geral']) && ($recusa['erros']['fretePorConta'] ?? '') === '' && $banco->passos === array(), 'valor de frete que nao e numero fica no campo: ' . json_encode($recusa));
$banco = (new BancoFalso())->quando('FROM T005', array($pedidoAberto));
[, $recusa] = $gravar(array('tipo' => 'pedido', 'chave' => '9', 'fretePorConta' => '8', 'frete' => '0'), $banco);
exigir(($recusa['erros']['fretePorConta'] ?? '') === 'Selecione um valor.' && !isset($recusa['geral']) && $banco->passos === array(), 'pedido pendente: opcao invalida no campo: ' . json_encode($recusa));
$banco = (new BancoFalso())->quando('FROM T005', array($pedidoAberto));
[, $recusa] = $gravar(array('tipo' => 'pedido', 'chave' => '9', 'fretePorConta' => '1', 'frete' => 'abc'), $banco);
exigir(($recusa['erros']['frete'] ?? '') === 'Tem que ser um número.' && !isset($recusa['geral']) && $banco->passos === array(), 'pedido pendente: valor que nao e numero no campo: ' . json_encode($recusa));

// Documento novo grava a transportadora escolhida, mesmo com transportadora no cliente.
$banco = (new BancoFalso(array(), '41'))
    ->quando('FROM D024', array(array_merge($clientePronto[0], array('D024_D022_Id' => '99'))))
    ->quando('FROM T005', array())
    ->quando('FROM D022', array(array('D022_Id' => '44', 'D022_Nome_Empresa' => 'Escolhida')));
[, $gravou] = $gravar(array('cliente' => '8', 'fretePorConta' => '0', 'frete' => '15', 'transportadora' => '44', 'tipoTransporte' => '3'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T003_D022_Id') && str_contains($sql, '44') && !str_contains($sql, '99') && str_contains($sql, 'T003_D036_Id') && str_contains($sql, '3'), 'orcamento novo grava a transportadora e o tipo escolhidos: ' . $sql);

$semTransportadora = array(array_merge($outroCliente[0], array('D024_D022_Id' => '')));
$banco = (new BancoFalso())
    ->quando('retornaCFOP', array(array('D006_Id' => '7')))
    ->quando('FROM T003', array($aberto))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $semTransportadora)
    ->quando('FROM T004', $itemTrocado)
    ->quando('FROM D022', array(array('D022_Id' => '2', 'D022_Nome_Empresa' => 'Rapida')));
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '12', 'fretePorConta' => '0', 'frete' => '10', 'transportadora' => '2'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T003_D022_Id = 2') && !str_contains($sql, 'T003_D022_Id = NULL'), 'troca sem transportadora no cliente mantem a do documento: ' . $sql);

// O CFOP é o da regra: destino, UF, substituição tributária e regime entram na conta.
$contextoCfop = static function (string $sql): array {
    if (str_contains($sql, 'D024_Id = 12')) {
        return array(array(
            'D018_Id' => '2', 'C004_D018_Id' => '1', 'D018_UF' => 'RJ',
            'D053_Flag_ST' => 'S', 'D149_Flag_ST' => 'S',
            'C004_Codigo_Regime_Tributario' => '1', 'D024_Codigo_Regime_Tributario' => '1',
        ));
    }
    if (str_contains($sql, 'D024_Id = 13')) {
        return array(array(
            'D018_Id' => '1', 'C004_D018_Id' => '1', 'D018_UF' => 'SP',
            'D053_Flag_ST' => 'N', 'D149_Flag_ST' => 'N',
            'C004_Codigo_Regime_Tributario' => '9', 'D024_Codigo_Regime_Tributario' => '9',
        ));
    }
    return array(array(
        'D018_Id' => '1', 'C004_D018_Id' => '1', 'D018_UF' => 'SP',
        'D053_Flag_ST' => 'N', 'D149_Flag_ST' => 'N',
        'C004_Codigo_Regime_Tributario' => '3', 'D024_Codigo_Regime_Tributario' => '3',
    ));
};
$regrasDestino = array(
    array(
        'D006_Id' => '6', 'qtdeRegras' => '9',
        'D137_Flag_Destino_Produto' => '6',
        'D137_Dentro_Fora_Estado' => 'D',
        'D137_UF_Tem_ST' => 'N',
        'D137_NCM_Tem_ST' => 'N',
        'D137_C004_Codigo_Regime_Tributario' => '3',
        'D137_D024_Codigo_Regime_Tributario' => '3',
    ),
    array(
        'D006_Id' => '7', 'qtdeRegras' => '5',
        'D137_Flag_Destino_Produto' => '1',
        'D137_Dentro_Fora_Estado' => 'F',
        'D137_Estados_Especificos' => 'RJ,MG',
        'D137_UF_Tem_ST' => 'S',
        'D137_NCM_Tem_ST' => 'S',
        'D137_C004_Codigo_Regime_Tributario' => '1',
        'D137_D024_Codigo_Regime_Tributario' => '1',
    ),
    array(
        'D006_Id' => '8', 'qtdeRegras' => '2',
        'D137_Flag_Destino_Produto' => '1',
        'D137_Dentro_Fora_Estado' => 'D',
        'D137_UF_Tem_ST' => 'N',
        'D137_NCM_Tem_ST' => 'N',
        'D137_C004_Codigo_Regime_Tributario' => '3',
        'D137_D024_Codigo_Regime_Tributario' => '3',
    ),
);
$casaContexto = static fn (string $sql): bool => str_contains($sql, 'retornaCFOP') && str_contains($sql, 'FROM D024');
$documentoDestino = array_merge($orcamentoAberto[0], array('T003_Flag_Destino_Produto' => '1'));
$banco = (new BancoFalso())
    ->quando($casaContexto, $contextoCfop)
    ->quando('retornaCFOP', $regrasDestino)
    ->quando('FROM D009', $produto)
    ->quando('FROM T003', array($documentoDestino))
    ->quando('FROM T004', array());
[, $gravou] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '9'), $banco);
$insert = '';
foreach ($banco->passos as $passo) {
    if (str_contains($passo, 'INSERT INTO T004')) {
        $insert = $passo;
    }
}
preg_match('/INSERT INTO T004 \(([^)]+)\) VALUES \(([^)]+)\)/', $insert, $casou);
$colunas = array_map('trim', explode(',', $casou[1] ?? ''));
$valores = array_map('trim', explode(',', $casou[2] ?? ''));
$indice = array_search('T004_D006_Id', $colunas, true);
exigir(($gravou['ok'] ?? false) === true && $indice !== false && ($valores[$indice] ?? '') === '8', 'incluir grava o CFOP da regra que casa destino, UF, ST e regime: ' . $insert);
exigir(str_contains($insert, 'T004_Flag_Destino_Produto') && str_contains($insert, "'1'"), 'o item novo leva o destino do cabeçalho: ' . $insert);

// Os critérios do produto e o contribuinte (VEN001.php:8842 e 9268-9419): 0 compara como 9,
// industrialização vale produzido, a NCM aceita o id da D149 e a ST retida vem da T289.
$cfopGravado = static function (BancoFalso $banco): string {
    foreach ($banco->passos as $passo) {
        if (preg_match('/INSERT INTO T004 \(([^)]+)\) VALUES \(([^)]+)\)/', $passo, $casou)) {
            $colunas = array_map('trim', explode(',', $casou[1]));
            $valores = array_map('trim', explode(',', $casou[2]));
            $i = array_search('T004_D006_Id', $colunas, true);
            return $i === false ? '' : (string) $valores[$i];
        }
    }
    return '';
};
$contextoProduto = array(array(
    'D018_Id' => '1', 'C004_D018_Id' => '1', 'D018_UF' => 'SP', 'D024_Flag_Contribuinte' => '0',
    'D149_Id' => '44', 'D005_Classificacao_Fiscal' => '73181500', 'D049_Flag_Tipo' => 'IN',
    'D001_Flag_Tipo' => 'PRODUZIDO', 'D001_Peso_Unitario_Kg' => '2', 'D001_D060_Id' => '3', 'D001_D003_Id' => '12',
));
$regrasProduto = array(
    array('D006_Id' => '30', 'qtdeRegras' => '9', 'D137_D024_Flag_Contribuinte' => '1'),
    array('D006_Id' => '31', 'qtdeRegras' => '8', 'D137_Produzido_Adquirido' => 'AD'),
    array('D006_Id' => '32', 'qtdeRegras' => '7', 'D137_ST_Retido' => 'S'),
    array('D006_Id' => '33', 'qtdeRegras' => '6', 'D137_Peso_Minimo' => '5', 'D137_Peso_Maximo' => '9'),
    array('D006_Id' => '34', 'qtdeRegras' => '5', 'D137_Flag_Origem_Pedido' => 'I'),
    array('D006_Id' => '35', 'qtdeRegras' => '4',
        'D137_D024_Flag_Contribuinte' => '9', 'D137_Produzido_Adquirido' => 'PD', 'D137_Flag_Tipo_IPI' => '1',
        'D137_NCM' => '10,44', 'D137_ST_Retido' => 'N', 'D137_D060_Ids' => '2,3', 'D137_D003_Ids' => '12,13'),
);
$banco = (new BancoFalso())
    ->quando('stRetido', array())
    ->quando($casaContexto, $contextoProduto)
    ->quando('retornaCFOP', $regrasProduto)
    ->quando('FROM D009', $produto)
    ->quando('FROM T003', $orcamentoAberto)
    ->quando('FROM T004', array());
[, $gravou] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '9'), $banco);
exigir(($gravou['ok'] ?? false) === true && $cfopGravado($banco) === '35', 'contribuinte 0 casa 9, IN casa PD, NCM pelo id da D149, sem ST retida: ' . json_encode(array($gravou, $banco->passos)));
$banco = (new BancoFalso())
    ->quando('stRetido', array(array('T289_Id' => '5')))
    ->quando($casaContexto, $contextoProduto)
    ->quando('retornaCFOP', $regrasProduto)
    ->quando('FROM D009', $produto)
    ->quando('FROM T003', $orcamentoAberto)
    ->quando('FROM T004', array());
[, $gravou] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '9'), $banco);
exigir(($gravou['ok'] ?? false) === true && $cfopGravado($banco) === '32', 'com saldo de ST retida casa a regra de ST retida: ' . $cfopGravado($banco));

$banco = (new BancoFalso())
    ->quando($casaContexto, $contextoCfop)
    ->quando('retornaCFOP', $regrasDestino)
    ->quando('FROM D009', $produto)
    ->quando('FROM T003', array($documentoDestino))
    ->quando('FROM T004', array(array(
        'T004_Id' => '1', 'T004_Item' => '1', 'destino' => '6',
        'T004_Quantidade' => '1', 'T004_Valor_Preco_Tabela' => '9', 'T004_Valor_Preco_Unitario' => '9', 'T004_Valor_Total_Preco' => '9',
    )))
    ->quando('FROM T006', array());
[, $gravou] = $item(array('acao' => 'alterar', 'chave' => '40', 'item' => '1', 'produto' => '15', 'quantidade' => '1', 'preco' => '9', 'descricao' => 'Parafuso'), $banco);
$sql = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($sql, 'T004_D006_Id = 6') && !str_contains($sql, 'T004_D006_Id = 8'), 'trocar o produto usa o destino do item: ' . $sql);

$clienteTreze = array(array(
    'D024_Id' => '13', 'D024_Nome_Fantasia' => 'GAMA', 'D024_Nome_Empresa' => 'GAMA LTDA',
    'D024_Flag_Lista_Preco' => '1', 'D024_Flag_Contribuinte' => '1', 'D024_C004_Id' => '3',
    'D024_Flag_Cliente' => 'S', 'D024_Flag_Ativo' => 'S',
));
$banco = (new BancoFalso())
    ->quando($casaContexto, $contextoCfop)
    ->quando('retornaCFOP', $regrasDestino)
    ->quando('FROM T003', array(array_merge($aberto, array('T003_Flag_Destino_Produto' => '1'))))
    ->quando('FROM T005', array())
    ->quando('FROM D024', array(array_merge($outroCliente[0], array('D024_D022_Id' => '3'))))
    ->quando('FROM T004', array(array_merge($itemTrocado[0], array('destino' => '1'))))
    ->quando('FROM D022', array(array('D022_Id' => '3', 'D022_Nome_Empresa' => 'Beta Log')));
[, $gravou] = $gravar(array('chave' => '40', 'cliente' => '12', 'fretePorConta' => '0', 'frete' => '10'), $banco);
$sql = implode("\n", $banco->passos);
$itemSql = '';
foreach ($banco->passos as $passo) {
    if (str_contains($passo, 'UPDATE T004')) {
        $itemSql = $passo;
    }
}
exigir(($gravou['ok'] ?? false) === true && str_contains($itemSql, 'T004_D006_Id = 7') && !str_contains($itemSql, 'T004_Valor_Preco'), 'trocar o cliente recalcula o CFOP da regra e deixa o preco: ' . $itemSql);

$banco = (new BancoFalso())
    ->quando($casaContexto, $contextoCfop)
    ->quando('retornaCFOP', $regrasDestino)
    ->quando('FROM T003', array(array_merge($aberto, array('T003_Flag_Destino_Produto' => '1'))))
    ->quando('FROM T005', array())
    ->quando('FROM D024', $clienteTreze)
    ->quando('FROM T004', array(array_merge($itemTrocado[0], array('destino' => '1'))));
[, $recusa] = $gravar(array('chave' => '40', 'cliente' => '13', 'fretePorConta' => '0', 'frete' => '10'), $banco);
exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['geral'] ?? ''), 'Parafuso ficou sem CFOP') && $banco->passos === array(), 'troca sem regra nao grava e cita o produto: ' . json_encode($recusa));

// Sem a linha de ICMS da empresa, o WHERE do Hardness (VEN001.php:8808) não devolve o cliente.
// O CFOP é o de dentro do estado, não o de fora que a UF do cadastro casaria.
$semLinhaDeIcms = static function (string $sql): array {
    if (preg_match('/WHERE D024_Id = \d+ AND D053_C004_Id = \d+/', $sql) === 1) {
        return array();
    }
    return array(array(
        'D018_Id' => '2', 'C004_D018_Id' => '1', 'D018_UF' => 'RJ',
        'D053_Flag_ST' => '', 'D149_Flag_ST' => 'N',
        'C004_Codigo_Regime_Tributario' => '1', 'D024_Codigo_Regime_Tributario' => '1',
    ));
};
$regrasSemIcms = array(
    array(
        'D006_Id' => '7', 'qtdeRegras' => '9',
        'D137_Flag_Destino_Produto' => '1',
        'D137_Dentro_Fora_Estado' => 'F',
        'D137_Estados_Especificos' => 'RJ',
        'D137_C004_Codigo_Regime_Tributario' => '1',
        'D137_D024_Codigo_Regime_Tributario' => '1',
    ),
    array(
        'D006_Id' => '4', 'qtdeRegras' => '1',
        'D137_Flag_Destino_Produto' => '1',
        'D137_Dentro_Fora_Estado' => 'D',
    ),
);
$banco = (new BancoFalso())
    ->quando($casaContexto, $semLinhaDeIcms)
    ->quando('retornaCFOP', $regrasSemIcms)
    ->quando('FROM D009', $produto)
    ->quando('FROM T003', array($documentoDestino))
    ->quando('FROM T004', array());
[, $gravou] = $item(array('acao' => 'incluir', 'chave' => '40', 'produto' => '15', 'quantidade' => '1', 'preco' => '9'), $banco);
$insert = '';
foreach ($banco->passos as $passo) {
    if (str_contains($passo, 'INSERT INTO T004')) {
        $insert = $passo;
    }
}
preg_match('/INSERT INTO T004 \(([^)]+)\) VALUES \(([^)]+)\)/', $insert, $casou);
$colunas = array_map('trim', explode(',', $casou[1] ?? ''));
$valores = array_map('trim', explode(',', $casou[2] ?? ''));
$indice = array_search('T004_D006_Id', $colunas, true);
exigir(($gravou['ok'] ?? false) === true && $indice !== false && ($valores[$indice] ?? '') === '4', 'sem ICMS da empresa o cliente some e o CFOP e o de dentro: ' . $insert);

// Liberar para Expedição (o Faturar do ven002, content.php:141-155): o documento diz se pode.
$documentoPedido = static function (string $flag, array $permissoes = array(14)): array {
    $banco = (new BancoFalso())->quando('FROM T005', array(array(
        'T005_Id' => '9', 'T005_T003_Id' => '40', 'T005_Flag_Status' => $flag, 'T005_Nome_Status' => 'X',
        'T005_Data_Emissao' => '2026-12-04', 'D024_Nome_Fantasia' => 'ACME', 'T005_Valor_Total' => '100',
    )));
    [, $documento] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=pedido&id=9', permissoes: $permissoes, banco: $banco);
    return $documento;
};
$doc = $documentoPedido('0');
exigir(($doc['liberar']['permitido'] ?? null) === true && !isset($doc['separar']) && !isset($doc['flag']), 'pendente libera e o flag nao vaza: ' . json_encode(array($doc['liberar'] ?? null, $doc['separar'] ?? null)));
foreach (array('9', '14', '15', '22', '26') as $flag) {
    exigir(($documentoPedido($flag)['liberar']['permitido'] ?? null) === true, 'o status ' . $flag . ' libera');
}
foreach (array('1', '2', '3', '6') as $flag) {
    exigir(($documentoPedido($flag)['liberar']['permitido'] ?? null) === false, 'o status ' . $flag . ' nao libera');
}
exigir(($documentoPedido('1')['separar']['permitido'] ?? null) === true, 'parado em Imprimir mostra o envio para a separacao');
exigir(($documentoPedido('0', array(14, 299))['liberar']['motivo'] ?? '') === 'Seu perfil não pode liberar pedido para a expedição.', 'a C029 299 tira a liberacao');

// Separar: o que a impressão autenticada fazia (EST002.php:100 e 130), direto para a Separação.
$bancoSeparar = static function (string $flag, array $falta = array()): BancoFalso {
    return (new BancoFalso())
        ->quando('SELECT T005_Id, T005_Flag_Status', array(array('T005_Id' => '9', 'T005_Flag_Status' => $flag, 'T005_Nome_Status' => 'Imprimir')))
        ->quando('SELECT DISTINCT D009_Id', array(array('D009_Id' => '50', 'Saldo' => '10')))
        ->quando('SELECT T006_Id, T006_Quantidade, T006_Quantidade_Estoque', array(
            array('T006_Id' => '1', 'T006_Quantidade' => '4', 'T006_Quantidade_Estoque' => '0', 'T005_Flag_Notificacao_Estoque' => 'N', 'T006_T005_Id' => '8', 'D006_Flag_Estoque' => 'D', 'T005_Flag_Status' => '0'),
            array('T006_Id' => '2', 'T006_Quantidade' => '3', 'T006_Quantidade_Estoque' => '3', 'T005_Flag_Notificacao_Estoque' => 'N', 'T006_T005_Id' => '7', 'D006_Flag_Estoque' => 'D', 'T005_Flag_Status' => '3'),
            array('T006_Id' => '3', 'T006_Quantidade' => '5', 'T006_Quantidade_Estoque' => '0', 'T005_Flag_Notificacao_Estoque' => 'N', 'T006_T005_Id' => '9', 'D006_Flag_Estoque' => 'D', 'T005_Flag_Status' => '1'),
            array('T006_Id' => '4', 'T006_Quantidade' => '1', 'T006_Quantidade_Estoque' => '1', 'T005_Flag_Notificacao_Estoque' => 'N', 'T006_T005_Id' => '9', 'D006_Flag_Estoque' => 'N', 'T005_Flag_Status' => '1'),
        ))
        ->quando('SELECT T006_T005_Id FROM T006', array(array('T006_T005_Id' => '8'), array('T006_T005_Id' => '9')))
        ->quando('SELECT T006_Id FROM T006', $falta);
};
$banco = $bancoSeparar('1');
[, $separou] = pedirJson('ven', 'crm', 'comando/separar', post: array('chave' => '9'), envio: true, permissoes: array(14), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($separou['ok'] ?? false) === true && ($separou['status'] ?? '') === '2', 'imprimir vai para a separacao: ' . json_encode($separou) . $sql);
exigir(str_contains($sql, "T006_Quantidade_Estoque = '10' WHERE T006_Id = 1") && str_contains($sql, "T005_Flag_Notificacao_Estoque = 'S' WHERE T005_Id = 8"), 'o primeiro item fica com o saldo inteiro e o pedido ganha o aviso: ' . $sql);
exigir(!str_contains($sql, 'WHERE T006_Id = 2') && str_contains($sql, "T006_Quantidade_Estoque = '3' WHERE T006_Id = 3"), 'o pedido em Emitir NF nao muda, mas consome o saldo: ' . $sql);
exigir(str_contains($sql, 'T006_Quantidade_Estoque = 0 WHERE T006_Id = 4'), 'o item sem estoque na CFOP zera');
exigir(str_contains($sql, "CALL T005_Gravar_Totalizacao_4('8')") && str_contains($sql, "CALL T005_Gravar_Totalizacao_4('9')"), 'a totalizacao dos pedidos do produto e refeita');
exigir(str_contains($sql, "T005_Flag_Status = '2'") && str_contains($sql, "T005_C007_Id_Separou = '7'") && str_contains($sql, "T005_Usuario_Pecas = '7'"), 'o status vai a 2 e quem liberou fica como quem imprimiu');
exigir(str_contains($sql, 'Enviou para separação') && end($banco->passos) === 'COMMIT', 'o historico registra e confirma');

$banco = $bancoSeparar('1');
[, $separou] = pedirJson('ven', 'crm', 'comando/separar', post: array('chave' => '9'), envio: true, permissoes: array(14), banco: $banco, hardness: array('C031' => array('desabilitarSeparacao' => 'S')));
exigir(($separou['status'] ?? '') === '10' && str_contains(implode("\n", $banco->passos), 'Enviou para conferência'), 'sem separacao vai para a conferencia');

$banco = $bancoSeparar('1', array(array('T006_Id' => '3')));
[, $recusa] = pedirJson('ven', 'crm', 'comando/separar', post: array('chave' => '9'), envio: true, permissoes: array(14), banco: $banco);
exigir(($recusa['geral'] ?? '') === 'Existem produtos sem estoque. Favor verificar.' && end($banco->passos) === 'ROLLBACK', 'sem estoque recusa e desfaz: ' . json_encode($recusa));

$banco = $bancoSeparar('6');
[, $ficou] = pedirJson('ven', 'crm', 'comando/separar', post: array('chave' => '9'), envio: true, permissoes: array(14), banco: $banco);
exigir(($ficou['ok'] ?? false) === true && $banco->passos === array(), 'em analise de credito fica como esta');

$banco = $bancoSeparar('0');
[, $recusa] = pedirJson('ven', 'crm', 'comando/separar', post: array('chave' => '9'), envio: true, permissoes: array(14), banco: $banco);
exigir(($recusa['geral'] ?? '') === 'Este pedido ainda não foi liberado para a expedição.' && $banco->passos === array(), 'pendente nao vai para a separacao');

[$status] = pedirJson('ven', 'crm', 'comando/separar', post: array('chave' => '9'), envio: true, permissoes: array(), banco: $bancoSeparar('1'));
exigir($status === 403, 'sem a C029 14 nao separa');

// A carteira do vendedor de fato (C007_Flag_Vendedor V): só os clientes de que ele é o vendedor principal.
$doVendedor = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'V')));
$banco = $doVendedor();
pedirJson('ven', 'crm', '', 'pagina=1', permissoes: array(14), banco: $banco, usuario: 7);
exigir(str_contains($banco->ultima('FROM T003'), 'T003_D024_Id IN (SELECT D024_Id FROM D024 WHERE D024_C007_Vendedor_Interno = 7)'), 'a lista de orcamentos do vendedor e da carteira: ' . $banco->ultima('FROM T003'));
$banco = $doVendedor();
pedirJson('ven', 'pedidos', '', 'pagina=1', permissoes: array(14), banco: $banco, usuario: 7);
exigir(str_contains($banco->ultima('FROM T005'), 'T005_D024_Id IN (SELECT D024_Id FROM D024 WHERE D024_C007_Vendedor_Interno = 7)'), 'a lista de pedidos do vendedor e da carteira: ' . $banco->ultima('FROM T005'));
$banco = (new BancoFalso())->quando('FROM C007', array(array('C007_Flag_Vendedor' => 'S')));
pedirJson('ven', 'crm', '', 'pagina=1', permissoes: array(14), banco: $banco, usuario: 7);
exigir(!str_contains($banco->ultima('FROM T003'), 'Vendedor_Interno = 7'), 'o supervisor ve todos: ' . $banco->ultima('FROM T003'));

$banco = $doVendedor()->quando('INNER JOIN D024', array(array('D024_C007_Vendedor_Interno' => '8')));
[$status] = pedirJson('ven', 'crm', 'consulta/documento', 'tipo=orcamento&id=40', permissoes: array(14), banco: $banco, usuario: 7);
exigir($status === 404, 'o vendedor nao abre orcamento de cliente de outro: ' . $status);
$banco = $doVendedor()->quando('INNER JOIN D024', array(array('D024_C007_Vendedor_Interno' => '8')));
[, $recusa] = pedirJson('ven', 'crm', 'comando/separar', post: array('chave' => '9'), envio: true, permissoes: array(14), banco: $banco, usuario: 7);
exigir(($recusa['geral'] ?? '') === Fx\Prog\Ven\Crm\Carteira::FORA && $banco->passos === array(), 'nem manda o pedido de outro para a separacao: ' . json_encode($recusa));
$banco = $doVendedor()->quando('FROM D024 WHERE D024_Id', array(array('D024_C007_Vendedor_Interno' => '8')));
[, $recusa] = pedirJson('ven', 'crm', 'comando/gravar', post: array('chave' => '', 'tipo' => 'orcamento', 'cliente' => '5'), envio: true, permissoes: array(14), banco: $banco, usuario: 7);
exigir(($recusa['geral'] ?? '') === Fx\Prog\Ven\Crm\Carteira::FORA && $banco->passos === array(), 'nem abre orcamento para cliente de outro: ' . json_encode($recusa));
$banco = $doVendedor();
pedirJson('ven', 'crm', 'consulta/clientes', 'q=acme', permissoes: array(14), banco: $banco, usuario: 7);
exigir(str_contains($banco->ultima('FROM D024 WHERE D024_Flag_Cliente'), 'D024_C007_Vendedor_Interno = 7'), 'a busca de cliente do orcamento e da carteira: ' . $banco->ultima('FROM D024 WHERE'));

// Depois do item e das alíquotas, as parcelas acompanham o total (impostos inclusos), com os mesmos prazos.
$recalcular = static function (string $total): BancoFalso {
    return (new BancoFalso())
        ->quando('FROM T090', array(
            array('prazo' => '28', 'portador' => '4', 'valor' => '300.00'),
            array('prazo' => '35', 'portador' => '4', 'valor' => '316.70'),
        ))
        ->quando('FROM T005', array(array('T005_Id' => '77', 'T005_C004_Id' => '3', 'T005_Data_Emissao' => '2026-12-14', 'T005_Valor_Total' => $total)));
};
$banco = $recalcular('633.68');
[, $refez] = pedirJson('ven', 'crm', 'comando/recalcularParcelas', post: array('chave' => '77', 'tipo' => 'pedido'), envio: true, permissoes: array(14), banco: $banco);
$sql = implode("\n", $banco->passos);
exigir(($refez['ok'] ?? false) === true && str_contains($sql, 'DELETE FROM T090 WHERE T090_T005_Id = 77') && str_contains($sql, "VALUES (77, 4, 1, '28', '2027-01-11', 316.84)") && str_contains($sql, "VALUES (77, 4, 2, '35', '2027-01-18', 316.84)"), 'as parcelas acompanham o total do pedido: ' . $sql);
$banco = $recalcular('616.70');
pedirJson('ven', 'crm', 'comando/recalcularParcelas', post: array('chave' => '77', 'tipo' => 'pedido'), envio: true, permissoes: array(14), banco: $banco);
exigir($banco->passos === array(), 'parcelas ja no total nao mudam');

// O recalcular do navegador refaz os impostos dos itens no servidor e depois as parcelas.
$banco = (new BancoFalso())
    ->quando('AS empresa FROM T005', array(array('empresa' => '3')))
    ->quando('T005_Flag_Devolucao', array(array('T005_Id' => '77', 'empresa' => '3', 'cliente' => '5', 'acp' => '1', 'D018_UF' => 'SP')))
    ->quando('AS origemGravada', array(array('id' => '901', 'numero' => '1', 'produto' => '12', 'cfop' => '6', 'origemGravada' => '0')))
    ->quando('FROM D006', array(array('D006_Id' => '6', 'D059_Id' => '1', 'D059_Codigo_ST' => '00', 'D006_Flag_Venda_Compra_Outros' => 'V')))
    ->quando('D009_IPI_3', array(array('D009_Id' => '12', 'D005_Id' => '40', 'D005_Classificacao_Fiscal' => '84818099', 'D049_Origem_Mercadoria' => '0', 'Aliquota_IPI' => '5')))
    ->quando('FROM T005 LEFT JOIN T005A', array(array('T005_Id' => '77', 'T005_C004_Id' => '3', 'T005_Data_Emissao' => '2026-12-14', 'T005_Valor_Total' => '0')));
[, $refez] = pedirJson('ven', 'crm', 'comando/recalcular', post: array('chave' => '77', 'tipo' => 'pedido'), envio: true, permissoes: array(14), banco: $banco);
$sql = implode("\n", $banco->passos);
exigir(($refez['ok'] ?? false) === true && str_contains($sql, "T006_D005_Id = '40', T006_Classificacao_Fiscal = '84818099', T006_Aliquota_IPI = '5.00'") && str_contains($sql, "CALL T006_Gravar_Totalizacao_4('901')")
    && str_contains($sql, "CALL T005_Gravar_Totalizacao_4('77')") && str_contains($sql, 'COMMIT'), 'recalcular grava os impostos e totaliza: ' . $sql . json_encode($refez));
$banco = (new BancoFalso())->quando('AS empresa FROM T005', array(array('empresa' => '9')));
[, $recusa] = pedirJson('ven', 'crm', 'comando/recalcular', post: array('chave' => '77', 'tipo' => 'pedido'), envio: true, permissoes: array(14), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'documento de outra empresa nao recalcula');

// Liberar para Expedição (Liberacao): a C029 299 tira; em análise comercial recusa; fora da alçada devolve erros.alcada.
[, $r] = pedirJson('ven', 'crm', 'comando/liberar', post: array('chave' => '50'), envio: true, permissoes: array(14, 299), banco: new BancoFalso());
exigir(($r['geral'] ?? '') === Fx\Prog\Ven\Crm\Documentos::SEM_PERMISSAO_LIBERAR, 'a 299 tira o liberar: ' . json_encode($r));
$banco = (new BancoFalso())->quando('FROM T005', array(array('T005_Id' => '50', 'T005_Flag_Status' => '13', 'T005_C004_Id' => '3')));
[, $r] = pedirJson('ven', 'crm', 'comando/liberar', post: array('chave' => '50'), envio: true, permissoes: array(14), banco: $banco);
exigir(($r['geral'] ?? '') === Fx\Prog\Ven\Crm\Liberacao::EM_ANALISE && $banco->passos === array(), 'em analise nao libera: ' . json_encode($r));
$banco = (new BancoFalso())
    ->quando('C007_Flag_Vendedor FROM C007', array(array('C007_Flag_Vendedor' => 'N')))
    ->quando('AS original', array(array('original' => '100', 'praticado' => '60')))
    ->quando('AS liberacao', array(array('liberacao' => '0', 'total' => '100', 'situacao' => '0')))
    ->quando('FROM T005', array(array('T005_Id' => '50', 'T005_Flag_Status' => '0', 'T005_C004_Id' => '3', 'T005_Valor_Total' => '100', 'D006_Flag_Gera_Contas' => 'N')))
    ->quando('FROM T006', array(array('T006_Codigo_Produto' => 'M8', 'Cfop' => '5', 'Ncm' => '9', 'T006_Flag_Origem_Produto' => '0')));
[, $r] = pedirJson('ven', 'crm', 'comando/liberar', post: array('chave' => '50'), envio: true, permissoes: array(14), banco: $banco);
exigir(str_contains($r['erros']['alcada'] ?? '', 'O desconto de 40,00% passa de 0,00%.') && count($banco->passos) === 1 && str_contains($banco->passos[0], "T005_Flag_Status_Liberacao = '4'"), 'fora da alcada: ' . json_encode($r) . implode("\n", $banco->passos));
$banco = (new BancoFalso())->quando('FROM T005', array(array('T005_Flag_Status' => '0', 'T005_Flag_Status_Liberacao' => '4', 'T005_Motivo_Pedido_Liberacao' => 'Perfil usuário: N<br />Motivo caiu na liberação (Alçadas):<br />Desconto alto<br />REGRAS:<br />x')));
[, $r] = pedirJson('ven', 'crm', 'comando/pedirAnalise', post: array('chave' => '50'), envio: true, permissoes: array(14), banco: $banco);
$sql = implode("\n", $banco->passos);
exigir(($r['ok'] ?? false) === true && str_contains($sql, "T005_Flag_Status = '13'") && str_contains($sql, "'Pediu aprovação: Desconto alto'"), 'pedir analise: ' . json_encode($r) . $sql);

echo "ok\n";
