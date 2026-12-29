<?php

// comex/02: a PO (imp/po), lista, ficha e itens (imp/poprodutos), do imp005 do Hardness (src/hardness3/prog/imp/imp005).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Servico\Gravacao;
use Fx\Prog\Imp\Di\Regras as DaDi;
use Fx\Prog\Imp\Po\Regras;
use Fx\Prog\Imp\Poprodutos\Regras as DoItem;

// A PO 50 e o item 61 são da empresa 3; a PO 51 e o item 62, de outra.
$base = static function (array $antes = array()): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')));
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("'fx_po_calculo", array())
        ->quando("SELECT T295_Id FROM T295 WHERE T295_Id = '51'", array())
        ->quando("WHERE T296_Id = '62' AND T295_C004_Id", array())
        ->quando('FROM C007', array(array('fx_valor' => '7', 'fx_texto' => 'ANA', 'C007_Id' => '7', 'C007_Primeiro_Nome' => 'ANA')))
        ->quando("'fx_po_situacao'", array(array('T295_Flag_Status' => '4', 'T295_Valor_Total' => '1250.50', 'T295_Liberou_Alcada_Valor_Total' => '1250.50', 'DIs' => '1')))
        ->quando("'fx_po_cabecalho'", array(array('T295_Ordem_Compra' => 'PO-1', 'T295_Flag_Status' => '4', 'T295_Nome_Status' => 'Saldo 40.00%', 'T295_Valor_Total' => '1250.5', 'T295_Liberou_Alcada_Observacao_Nao_Liberado' => 'ANTIGO',
            'D024_Nome_Empresa' => 'ACME', 'D030_Nome_Pais' => 'CHINA', 'D044_Simbolo' => 'US$', 'Itens' => '2', 'Peso' => '10', 'Saldo' => '40', 'Divergencia' => 'S')))
        ->quando("'fx_di_produto'", array(array('D001_Id' => '100', 'D001_Codigo_Produto' => 'P10', 'D001_Descricao_Produto' => 'PARAFUSO', 'D001_Descricao_Ingles' => 'BOLT', 'D001_Peso_Unitario_Kg' => '0.01234', 'D001_D037_Id' => '1',
            'D005_Id' => '20', 'D149_Imposto_Importacao' => '16', 'D149_Importacao_IPI' => '6.5', 'D149_Importacao_PIS' => '2.1', 'D149_Importacao_COFINS' => '9.65', 'D001A_Largura' => null, 'D001A_Altura' => null, 'D001A_Comprimento' => null)))
        ->quando("'fx_di_icms'", array(array('D053_Aliquota_ICMS_Importacao' => '19.5', 'D053_Aliquota_ICMS_Presumido_Importacao' => null)))
        ->quando("'fx_po_codigo'", array(array('D083_Codigo_Produto_Fornecedor' => 'X-99')));
};
$po = static fn (string $caminho = '', string $query = '', array $post = array(), bool $envio = false, ?BancoFalso $banco = null, array $permissoes = array(261), array $hardness = array()): array
    => pedirJson('imp', 'po', $caminho, $query, $post, $envio, $permissoes, $banco ?? $base(), $hardness);
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);
$campos = static fn (array $ficha): array => array_column($ficha['campos'], null, 'id');

// A lista: as POs da empresa da sessão, com o que o imp005GridDi mostra e os status de hoje.
[$status, $lista, $banco] = $po();
exigir($status === 200, 'a lista abre: ' . $status);
$rotulos = array_column($lista['colunas'], 'rotulo');
foreach (array('Purchase Order', 'Fornecedor', 'País', 'Forma transporte', 'Despachante', 'Porto', 'Produtos R$', 'Peso total', 'Status', 'Data embarque', 'Previsão chegada', 'Data LI', 'Início demurrage', 'Saldo', 'Comprador', 'Analista', 'D.I.') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'falta a coluna ' . $rotulo . ': ' . json_encode($rotulos));
}
exigir(str_contains($banco->ultima('LIMIT'), 'T295_C004_Id = 3'), 'só da empresa: ' . $banco->ultima('LIMIT'));
foreach (array('Pendente', 'Análise', 'Negado', 'Aprovado', 'Saldo parcial', 'Finalizado', 'Cancelado') as $situacao) {
    exigir(str_contains(json_encode($lista, JSON_UNESCAPED_UNICODE), '"' . $situacao . '"'), 'falta o status ' . $situacao);
}
[$status, $lista] = $po('lista/produtos');
exigir($status === 200 && in_array('Unitário ME', array_column($lista['colunas'], 'rotulo'), true), 'a aba Produtos: ' . $status);

// Sem a permissão da PO (261), nada abre nem grava: a 49 é da D.I.
$cabecalho = array('T295_Ordem_Compra' => 'PO-1', 'T295_D024_Id' => '55', 'T295_Data_Emissao' => '01/12/2026', 'T295_Data_Embarque' => '10/12/2026', 'T295_Data_Previsao' => '20/01/2027', 'T295_Data_Licenca_Importacao' => '05/12/2026',
    'T295_Data_Inicio_Demurrage' => '25/01/2027', 'T295_Cotacao_ME' => '5,1234', 'T295_Shipping_Term' => 'FOB', 'T295_Shipping_Condition' => 'BY SEA', 'T295_Payment_Term' => '30 DAYS', 'T295_Transfer_Fe' => '15,5000',
    'T295_Important_Remark' => 'KEEP DRY', 'T295_Ship_To' => 'SANTOS', 'T295_C004_Id' => '9', 'T295_Flag_Status' => '3');
foreach (array(array(''), array('lista/produtos'), array('form', 'acaoId=50'), array('form', 'acaoId=50', $cabecalho, true), array('filha/produtos/50')) as $pedido) {
    [$status, , $banco] = $po($pedido[0], $pedido[1] ?? '', $pedido[2] ?? array(), $pedido[3] ?? false, permissoes: array(49, 260));
    exigir($status === 403 && $banco->passos === array(), 'sem a C029 261 recusa ' . json_encode($pedido) . ': ' . $status);
}
[$status] = pedirJson('imp', 'poprodutos', '', permissoes: array(49), banco: $base());
exigir($status === 403, 'sem a C029 261 os itens não abrem: ' . $status);

// A ficha: os itens ao lado, o saldo e o status no cabeçalho.
[$status, $ficha] = $po('form', 'acaoId=50');
exigir($status === 200 && ($ficha['filhas'][0]['rota'] ?? '') === '/fx/imp/po/filha/produtos/50/', 'a ficha leva os itens: ' . json_encode($ficha['filhas'] ?? $ficha));
exigir(($ficha['cabecalho']['selos'] ?? null) === array('Saldo 40.00%', 'Com divergência'), 'o status da PO; o motivo só na negada: ' . json_encode($ficha['cabecalho'] ?? null));
exigir(in_array(array('rotulo' => 'Total ME', 'valor' => 'US$ 1.250,50'), $ficha['cabecalho']['resumo'], true) && in_array(array('rotulo' => 'Saldo', 'valor' => '40,00'), $ficha['cabecalho']['resumo'], true), 'o total e o saldo: ' . json_encode($ficha['cabecalho']));
[, $ficha] = $po('form', 'acaoId=50', banco: $base(array("'fx_po_cabecalho'" => array(array('T295_Flag_Status' => '2', 'T295_Nome_Status' => 'Negado', 'T295_Liberou_Alcada_Observacao_Nao_Liberado' => 'CARO')))));
exigir(($ficha['cabecalho']['selos'] ?? null) === array('Negado', 'Motivo: CARO'), 'a negada diz o motivo: ' . json_encode($ficha['cabecalho'] ?? null));

// Só a alçada 4 troca o comprador (form.php:43-46).
[, $ficha] = $po('form');
exigir(($campos($ficha)['T295_C007_Id']['valor'] ?? '') === '7' && ($campos($ficha)['T295_Data_Emissao']['valor'] ?? '') !== '', 'os padrões da PO nova: ' . json_encode($campos($ficha)['T295_C007_Id']));
[, $resposta, $banco] = $po('form', 'acaoId=50', array('T295_C007_Id' => '8') + $cabecalho, true);
exigir(($resposta['ok'] ?? false) === true && !str_contains($passos($banco), 'T295_C007_Id'), 'sem a alçada 4 o comprador não muda: ' . $passos($banco));
[, $resposta, $banco] = $po('form', 'acaoId=50', array('T295_C007_Id' => '8') + $cabecalho, true, hardness: array('nivelAlcada' => 4));
exigir(str_contains($passos($banco), "T295_C007_Id = '8'"), 'com a alçada 4 muda: ' . json_encode($resposta) . $passos($banco));

// Incluir e alterar o cabeçalho. A empresa é a da sessão, e o status não vem do envio.
foreach (array('' => 'INSERT INTO T295 ', 'acaoId=50' => 'UPDATE T295 SET T295_Ordem_Compra') as $query => $comando) {
    [, $resposta, $banco] = $po('form', $query, $cabecalho, true);
    $texto = $passos($banco);
    exigir(($resposta['ok'] ?? false) === true && str_contains($texto, $comando), 'grava: ' . json_encode($resposta) . $texto);
    foreach (array("'2026-12-10'", "'2027-01-20'", "'2026-12-05'", "'2027-01-25'", "'FOB'", "'BY SEA'", "'30 DAYS'", "'15.5000'", "'KEEP DRY'", "'SANTOS'") as $valor) {
        exigir(str_contains($texto, $valor), 'grava ' . $valor . ': ' . $texto);
    }
    exigir(!str_contains($texto, "'9'") && !str_contains($texto, 'T295_Flag_Status'), 'nem a empresa nem o status do envio valem: ' . $texto);
    if ($query === '') {
        exigir(str_contains($texto, 'SET T295_C004_Id = 3, T295_C007_Id = IF(IFNULL(T295_C007_Id, 0) > 0, T295_C007_Id, 7)') && str_contains($texto, 'SELECT C004_Observao_Purchase_Order FROM C004 WHERE C004_Id = 3') && str_contains($texto, "T295_Somar_PIS_Custo = 'S'"), 'a PO nova: ' . $texto);
    }
}
// A previsão de chegada decide se a PO conta como OC do produto.
exigir(str_contains($texto, 'WHERE D009_Id IN (SELECT T296_D009_Id FROM T296 WHERE T296_T295_Id = 50)'), 'refaz a OC dos produtos: ' . $texto);
[, $resposta] = $po('form', 'acaoId=50', array('T295_Codigo_Moeda' => 'USD') + $cabecalho, true);
exigir(($resposta['erros']['T295_Codigo_Moeda'] ?? '') === DaDi::SO_NUMERO, 'código da moeda só com número: ' . json_encode($resposta));

// A PO não se exclui (só se cancela).
[$status, $resposta, $banco] = $po('comando/excluir', post: array('chave' => '50', 'confirmado' => 'S'), envio: true);
exigir(($resposta['ok'] ?? false) !== true && $banco->passos === array(), 'a PO não se exclui: ' . $status . json_encode($resposta));

// PO de outra empresa: não abre, não grava, nem mostra ou recebe itens.
$item = array('T296_D009_Id' => '900', 'T296_Descricao_Produto' => 'BOLT', 'T296_Quantidade' => '10,000', 'T296_Valor_Custo_Unitario' => '2,5000000', 'T296_D037_Id' => '1', 'T296_D005_Id' => '20', 'T296_Quantidade_Container' => '0,000', 'T296_Flag_Finalizar_Compra' => 'N', 'T296_Codigo_Produto_Fornecedor' => 'X-99');
foreach (array(array('form', 'acaoId=51'), array('form', 'acaoId=51', $cabecalho, true), array('filha/produtos/51'), array('filha/produtos/51/form', '', $item, true)) as $pedido) {
    [$status, $resposta, $banco] = $po(...$pedido);
    exigir(($status !== 200 || ($resposta['ok'] ?? true) === false) && $banco->passos === array(), 'a PO de outra empresa é recusada em ' . $pedido[0] . ': ' . json_encode($resposta));
}
[, $resposta, $banco] = pedirJson('imp', 'poprodutos', 'form', 'acaoId=62', $item + array('T296_T295_Id' => '50'), true, array(261), $base());
exigir(($resposta['geral'] ?? '') === Gravacao::FORA_DA_TELA && $banco->passos === array(), 'o item de outra empresa: ' . json_encode($resposta));
foreach (array(array('', '51'), array('acaoId=61', '51'), array('acaoId=61', '')) as [$query, $para]) {
    [, $resposta, $banco] = pedirJson('imp', 'poprodutos', 'form', $query, $item + array('T296_T295_Id' => $para), true, array(261), $base());
    exigir(($resposta['geral'] ?? '') === Regras::SEM_PO && $banco->passos === array(), 'o item não vai para a PO de outra empresa: ' . json_encode($resposta));
}

[, $resposta, $banco] = pedirJson('imp', 'poprodutos', 'form', 'acaoId=61', $item + array('T296_T295_Id' => '52'), true, array(261), $base(array("WHERE T296_Id = '61' AND T296_T295_Id = '52'" => array())));
exigir(($resposta['geral'] ?? '') === DoItem::OUTRA_PO && $banco->passos === array(), 'o item não troca de PO: ' . json_encode($resposta));

// Os itens da PO, e o produto escolhido preenche o resto, com o código dele no fornecedor.
[$status, , $banco] = $po('filha/produtos/50');
exigir($status === 200 && str_contains($banco->ultima('LIMIT'), "T296_T295_Id = '50'") && str_contains($banco->ultima('LIMIT'), 'T295_C004_Id = 3'), 'os itens da PO: ' . $banco->ultima('LIMIT'));
[, $calculo, $banco] = $po('filha/produtos/50/form/calcular', post: array('campo' => 'T296_D009_Id', 'T296_D009_Id' => '900', 'T296_T295_Id' => '50'), envio: true);
$v = $calculo['valores'] ?? array();
exigir(($v['T296_Descricao_Produto'] ?? '') === 'BOLT' && ($v['T296_Codigo_Produto_Fornecedor'] ?? '') === 'X-99' && ($v['T296_Peso_Kg_Liquido_Unitario'] ?? '') === '0,012340'
    && ($v['T296_Aliquota_Imposto_Importacao'] ?? '') === '16,00' && ($v['T296_Aliquota_ICMS'] ?? '') === '19,50', 'o produto preenche: ' . json_encode($calculo));
exigir(str_contains($banco->ultima("'fx_di_icms'"), 'FROM T295 LEFT JOIN D118 ON D118_Id = T295_D118_Id'), 'o ICMS é o do porto da PO');

// Quem só tem a PO abre as lupas de produto e de fornecedor.
[, $ficha] = $po('form');
exigir(str_contains(json_encode($campos($ficha)['T295_D024_Id'], JSON_UNESCAPED_SLASHES), '/fx/imp/fornecedoresdadi/'), 'a lupa do fornecedor');
foreach (array('produtosdadi', 'fornecedoresdadi') as $lupa) {
    [$status] = pedirJson('imp', $lupa, '', permissoes: array(261), banco: $base());
    exigir($status === 200, 'a lupa ' . $lupa . ' abre com a 261: ' . $status);
}

// Incluir o item: código do cadastro, totais, saldo, e o total da PO.
[, $resposta, $banco] = $po('filha/produtos/50/form', post: $item, envio: true);
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, 'INSERT INTO T296 ') && str_contains($texto, "'50'") && str_contains($texto, "'P10'"), 'inclui o item na PO da rota: ' . json_encode($resposta) . $texto);
$ordem = array('T296_Valor_Total_Custo = T296_Valor_Custo_Unitario * T296_Quantidade', "CALL T296_Gravar_Saldo_Disponivel('1', 'U')", 'UPDATE T295 SET T295_Valor_Total = ', 'UPDATE T295 SET T295_Flag_Status = ', 'UPDATE T295 SET T295_Nome_Status = ', 'SET D009_Quantidade_OC = ');
$em = array_map(static fn (string $trecho): int|false => strpos($texto, $trecho), $ordem);
$certa = $em;
sort($certa);
exigir(!in_array(false, $em, true) && $em === $certa, 'o item, o saldo, o total, o status e a OC, nessa ordem: ' . json_encode($em) . $texto);
[, $resposta] = $po('filha/produtos/50/form', post: array('T296_Quantidade' => '0') + $item, envio: true);
exigir(isset($resposta['erros']['T296_Quantidade']), 'quantidade maior que zero: ' . json_encode($resposta));
[, $resposta] = $po('filha/produtos/50/form', post: array('T296_D009_Id' => '') + $item, envio: true);
exigir(isset($resposta['erros']['T296_D009_Id']), 'o produto é obrigatório: ' . json_encode($resposta));
[, $resposta, $banco] = $po('filha/produtos/50/form', post: $item, envio: true, hardness: array('C031' => array('permitirProdutosDuplicadosImportacao' => 'N')));
exigir(($resposta['erros']['T296_D009_Id'] ?? '') === DoItem::REPETIDO && $banco->passos === array(), 'produto repetido: ' . json_encode($resposta));

// Alterar o item: o código do fornecedor vai para o cadastro e o produto que saiu refaz a OC.
[, $resposta, $banco] = $po('filha/produtos/50/form', 'acaoId=61', array('T296_Flag_Finalizar_Compra' => 'S') + $item, true, $base(array("SELECT T296_D009_Id FROM T296 WHERE T296_Id = '61'" => array(array('T296_D009_Id' => '901')))));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "T296_Flag_Finalizar_Compra = 'S'") && str_contains($texto, "CALL T296_Gravar_Saldo_Disponivel('61', 'U')") && str_contains($texto, 'UPDATE D083 ') && str_contains($texto, 'INSERT INTO D083 ') && str_contains($texto, 'WHERE D009_Id IN (901)'), 'altera o item: ' . json_encode($resposta) . $texto);

// Excluir o item: a Quotation recebe o saldo de volta, e a PO soma de novo.
$excluir = static fn (array $antes = array()): array => $po('filha/produtos/50/comando/excluir', post: array('chave' => '61', 'confirmado' => 'S'), envio: true, banco: $base($antes + array(
    'SELECT * FROM T296 WHERE' => array(array('T296_Id' => '61', 'T296_T295_Id' => '50', 'T296_D009_Id' => '900', 'T296_T294_Id' => '40')), 'INFORMATION_SCHEMA' => array(),
)));
[, $resposta, $banco] = $excluir();
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && (int) strpos($texto, 'DELETE FROM T296 ') < (int) strpos($texto, 'UPDATE T294 SET T294_Quantidade_Saldo') && (int) strpos($texto, 'UPDATE T294 SET T294_Quantidade_Saldo') < (int) strpos($texto, 'UPDATE T293 SET T293_Flag_Status')
    && strpos($texto, 'DELETE FROM T296 ') < strpos($texto, 'UPDATE T295 SET T295_Valor_Total') && str_contains($texto, 'WHERE T295_Id IN (50)') && str_contains($texto, 'WHERE D009_Id IN (900)'), 'exclui o item: ' . json_encode($resposta) . $texto);
[, $resposta, $banco] = $excluir(array('SELECT * FROM T296 WHERE' => array(array('T296_Id' => '61', 'T296_T295_Id' => '50', 'T296_D009_Id' => '900', 'T296_T294_Id' => null))));
exigir(($resposta['ok'] ?? false) === true && !str_contains($passos($banco), 'T293'), 'o item digitado não mexe em Quotation: ' . $passos($banco));
[, $resposta, $banco] = $excluir(array('INFORMATION_SCHEMA' => array(array('TABLE_NAME' => 'T055', 'COLUMN_NAME' => 'T055_T296_Id', 'TABLE_COMMENT' => 'Itens da D.I.'))));
exigir(($resposta['ok'] ?? true) === false && $banco->passos === array(), 'o item que já virou D.I. fica: ' . json_encode($resposta));

// O menu Importação continua no Hardness até o ticket 13.
$menu = array_values(array_filter(require dirname(__DIR__) . '/menu/entradas.php', static fn (array $e): bool => ($e['codigo'] ?? '') === 'IMP'));
exigir(isset($menu[0]['legado']) && !isset($menu[0]['tela']), 'o menu continua no Hardness');

echo "ok\n";
