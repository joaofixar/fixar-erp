<?php

// comex/12: a Quotation (imp/quotation), lista, ficha, itens, itens da OC, despesas, cálculo, comparação do grupo e
// geração da PO, pela rota JSON. No Hardness, imp004 (src/hardness3/prog/imp/imp004) e IMP004.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Servico\Gravacao;
use Fx\Prog\Imp\Gerarpo\Gerar;
use Fx\Prog\Imp\Gerarpo\Regras as DaGeracao;
use Fx\Prog\Imp\Quotation\Regras;
use Fx\Prog\Imp\Quotationoc\Trazer;
use Fx\Prog\Imp\Quotationprodutos\Excluir;

// A Quotation 40 e o item 71 são da empresa 3; a Quotation 41 e o item 72, de outra.
$doCalculo = array(
    "'fx_quotation_calculo'" => array(array('T293_Id' => '40', 'T293_Cotacao_ME' => '5.0000', 'T293_Cotacao_CC' => '0.0000')),
    "'fx_quotation_calculo_itens'" => array(array('T294_Id' => '71', 'T294_T293_Id' => '40', 'T294_Quantidade' => '10.00000', 'T294_Valor_Custo_Unitario' => '2.0000000', 'T294_Peso_Kg_Liquido_Unitario' => '1.000000',
        'T294_Aliquota_Imposto_Importacao' => '10.00', 'T294_Aliquota_IPI' => '0.00', 'T294_Aliquota_PIS' => '0.00', 'T294_Aliquota_COFINS' => '0.00', 'T294_Aliquota_ICMS' => '0.00', 'T294_Aliquota_ICMS_Presumido' => '0.00',
        'T294_Percentual_Reducao_ICMS_Presumido' => '0.00', 'T294_Cotacao_CC' => '0.0000', 'T294_Flag_Calculo_Manual' => 'N', 'T294_Valor_Adicao' => null)),
    "'fx_quotation_calculo_despesas'" => array(array('T299_Id' => '5', 'T299_T293_Id' => '40', 'T299_Flag_Tipo' => 'V', 'T299_Flag_ME' => 'N', 'T299_Cotacao_ME' => '0.0000', 'T299_Valor' => '50.0000', 'T299_Flag_Tipo_Rateio' => 'C',
        'T299_Flag_Soma_Base_II' => 'N', 'T299_Flag_Soma_Base_IPI' => 'N', 'T299_Flag_Soma_Base_PIS' => 'N', 'T299_Flag_Soma_Base_COFINS' => 'N', 'T299_Flag_Soma_Base_ICMS' => 'N', 'T299_Flag_Soma_Custo' => 'S', 'T299_Flag_Soma_Preco_NFe' => 'N',
        'D191_Descricao_Despesa' => 'DESEMBARACO', 'D191_Tipo_Despesa' => '1', 'D191_Tipo' => '1')),
);
$base = static function (array $antes = array()) use ($doCalculo): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')));
    foreach ($antes + $doCalculo as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("'fx_item_da_oc'", array())
        ->quando("SELECT T293_Id FROM T293 WHERE T293_Id = '41'", array())
        ->quando("WHERE T294_Id = '72' AND T293_C004_Id", array())
        ->quando('FROM C007', array(array('fx_valor' => '7', 'fx_texto' => 'ANA', 'C007_Id' => '7', 'C007_Primeiro_Nome' => 'ANA')))
        ->quando("'fx_quotation_cabecalho'", array(array('T293_Nome_Status' => 'Saldo 40.00%', 'T293_Valor_VMLE' => '1250.5', 'T293_Cotacao_ME' => '5', 'D024_Nome_Empresa' => 'ACME', 'D030_Nome_Pais' => 'CHINA', 'D044_Simbolo' => 'US$', 'Itens' => '2', 'Saldo' => '40', 'TotalCusto' => '800')))
        ->quando("'fx_di_produto'", array(array('D001_Id' => '100', 'D001_Codigo_Produto' => 'P10', 'D001_Descricao_Produto' => 'PARAFUSO', 'D001_Descricao_Ingles' => 'BOLT', 'D001_Peso_Unitario_Kg' => '0.01234', 'D001_D037_Id' => '1',
            'D005_Id' => '20', 'D149_Imposto_Importacao' => '16', 'D149_Importacao_IPI' => '6.5', 'D149_Importacao_PIS' => '2.1', 'D149_Importacao_COFINS' => '9.65', 'D001A_Largura' => null, 'D001A_Altura' => null, 'D001A_Comprimento' => null)))
        ->quando("'fx_di_icms'", array(array('D053_Aliquota_ICMS_Importacao' => '19.5', 'D053_Aliquota_ICMS_Presumido_Importacao' => null)))
        ->quando("'fx_quotation_codigo'", array(array('D083_Codigo_Produto_Fornecedor' => 'X-99')))
        ->quando('INFORMATION_SCHEMA', array())
        ->quando('SHOW COLUMNS', array())
        ->quando('FROM D190 ORDER', array(array('D190_Id' => '4', 'D190_Tipo_Despesa' => 'MARITIMO')))
        ->quando('FROM D192 LEFT JOIN D191', array(array('D191_Descricao_Despesa' => 'FRETE', 'D192_Flag_Tipo' => 'V')))
        ->quando('SELECT * FROM T299 WHERE T299_T293_Id', array());
};
$q = static fn (string $caminho = '', string $query = '', array $post = array(), bool $envio = false, ?BancoFalso $banco = null, array $permissoes = array(260), array $hardness = array()): array
    => pedirJson('imp', 'quotation', $caminho, $query, $post, $envio, $permissoes, $banco ?? $base(), $hardness);
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);
$ok = static fn (array $resposta): bool => ($resposta['ok'] ?? false) === true;
$emOrdem = static function (string $texto, array $trechos): bool {
    $onde = array_map(static fn (string $trecho): int|false => strpos($texto, $trecho), $trechos);
    $certa = $onde;
    sort($certa);
    return !in_array(false, $onde, true) && $onde === $certa;
};

// A lista: fornecedor, emissão, totais, status e saldo, só da empresa; e os produtos de todas.
[$status, $lista, $banco] = $q();
$rotulos = array_column($lista['colunas'] ?? array(), 'rotulo');
exigir($status === 200 && array_diff(array('Emissão', 'Fornecedor', 'País', 'Forma transporte', 'Produtos ME', 'Produtos R$', 'Valor NFe R$', 'Custo R$', 'Frete R$', 'Peso total', 'Saldo', 'Status', 'PO', 'Cálculo'), $rotulos) === array(), 'as colunas: ' . $status . json_encode($rotulos));
exigir(str_contains($banco->ultima('LIMIT'), 'T293_C004_Id = 3'), 'só da empresa: ' . $banco->ultima('LIMIT'));
exigir(array_column($lista['abas'], 'rota') !== array() && in_array('/fx/imp/gerarpo/', array_column($lista['abas'], 'rota'), true), 'a aba Gerar PO: ' . json_encode($lista['abas']));
[$status, $produtos] = $q('lista/produtos');
exigir($status === 200 && in_array('Unitário ME', array_column($produtos['colunas'], 'rotulo'), true), 'a aba Produtos: ' . $status);

// Pede a 260 em tudo; a 261 é da PO.
$cabecalho = array('T293_D024_Id' => '55', 'T293_Data_Emissao' => '01/12/2026', 'T293_D044_Id' => '2', 'T293_Cotacao_ME' => '5,1234', 'T293_D118_Id' => '6', 'T293_Codigo_Incoterms' => 'FOB', 'T293_Flag_Transporte_DI' => '1', 'T293_Shipping_Term' => 'FOB SHANGHAI',
    'T293_C004_Id' => '9', 'T293_Flag_Status' => '3', 'T293_Grupo' => '12');
foreach (array(array(''), array('lista/produtos'), array('form', 'acaoId=40', $cabecalho, true), array('filha/produtos/40'), array('filha/despesas/40'), array('filha/oc/40'), array('filha/grupo/40'), array('comando/duplicar', '', array('chave' => '40', 'fornecedor' => '55'), true)) as $pedido) {
    [$status, , $banco] = $q($pedido[0], $pedido[1] ?? '', $pedido[2] ?? array(), $pedido[3] ?? false, permissoes: array(49, 261));
    exigir($status === 403 && $banco->passos === array(), 'sem a C029 260 recusa ' . $pedido[0] . ': ' . $status);
}
foreach (array('quotationprodutos', 'quotationdespesas', 'quotationoc', 'quotationgrupo', 'gerarpo') as $tela) {
    [$status] = pedirJson('imp', $tela, '', permissoes: array(49, 261), banco: $base());
    exigir($status === 403, 'sem a C029 260 a ' . $tela . ' não abre: ' . $status);
}
foreach (array('produtosdadi', 'fornecedoresdadi') as $lupa) {
    [$status] = pedirJson('imp', $lupa, '', permissoes: array(260), banco: $base());
    exigir($status === 200, 'a lupa ' . $lupa . ' abre com a 260: ' . $status);
}

// A ficha: as filhas, o saldo e o status.
[, $ficha] = $q('form', 'acaoId=40');
exigir(array_column($ficha['filhas'] ?? array(), 'rota') === array('/fx/imp/quotation/filha/produtos/40/', '/fx/imp/quotation/filha/despesas/40/', '/fx/imp/quotation/filha/oc/40/', '/fx/imp/quotation/filha/grupo/40/'), 'as filhas: ' . json_encode($ficha['filhas'] ?? $ficha));
exigir(in_array('Saldo 40.00%', $ficha['cabecalho']['selos'], true) && in_array(array('rotulo' => 'Total R$', 'valor' => '6.252,50'), $ficha['cabecalho']['resumo'], true), 'o cabeçalho: ' . json_encode($ficha['cabecalho'], JSON_UNESCAPED_UNICODE));

// Incluir: a empresa, a observação padrão e o grupo só dela; o que veio do envio não vale.
[, $resposta, $banco] = $q('form', '', $cabecalho, true);
$texto = $passos($banco);
exigir($ok($resposta) && str_contains($texto, 'INSERT INTO T293 ') && str_contains($texto, "'5.1234'") && str_contains($texto, 'SET T293_C004_Id = 3') && str_contains($texto, 'C004_Observao_Cotation') && str_contains($texto, 'T293_Grupo = T293_Id') && !str_contains($texto, "'12'") && !str_contains($texto, 'T293_Flag_Status'), 'inclui: ' . json_encode($resposta) . $texto);
[, $resposta, $banco] = $q('form', 'acaoId=40', $cabecalho, true);
exigir($ok($resposta) && str_contains($passos($banco), 'UPDATE T293 SET') && !str_contains($passos($banco), 'T293_Grupo'), 'altera sem mudar o grupo: ' . json_encode($resposta) . $passos($banco));

// Os itens: incluir, alterar e excluir refazem o total, o saldo e o status; de outra empresa, nada.
$item = array('T294_D009_Id' => '900', 'T294_Descricao_Produto' => 'BOLT', 'T294_Quantidade' => '10,000', 'T294_Valor_Custo_Unitario' => '2,5000000', 'T294_D037_Id' => '1', 'T294_D005_Id' => '20', 'T294_Quantidade_Container' => '0,000', 'T294_Flag_Finalizar_Compra' => 'N', 'T294_Codigo_Produto_Fornecedor' => 'X-99');
[, $calculo] = $q('filha/produtos/40/form/calcular', '', array('campo' => 'T294_D009_Id', 'T294_D009_Id' => '900', 'T294_T293_Id' => '40'), true);
$v = $calculo['valores'] ?? array();
exigir(($v['T294_Descricao_Produto'] ?? '') === 'BOLT' && ($v['T294_Codigo_Produto_Fornecedor'] ?? '') === 'X-99' && ($v['T294_Aliquota_Imposto_Importacao'] ?? '') === '16,00' && ($v['T294_Aliquota_ICMS'] ?? '') === '19,50', 'o produto preenche: ' . json_encode($calculo));
foreach (array('' => 'INSERT INTO T294 ', 'acaoId=71' => 'UPDATE T294 SET') as $query => $comando) {
    [, $resposta, $banco] = $q('filha/produtos/40/form', $query, $item, true);
    $texto = $passos($banco);
    exigir($ok($resposta) && $emOrdem($texto, array($comando, 'T294_Valor_Total_Custo = T294_Valor_Custo_Unitario * T294_Quantidade', 'UPDATE T294 SET T294_Quantidade_Saldo = GREATEST(', 'UPDATE T293 SET T293_Flag_Status = ', 'UPDATE T293 SET T293_Nome_Status = ', 'UPDATE T293 SET T293_Valor_VMLE = '))
        && !str_contains($texto, 'T295_Valor_Total') && !str_contains($texto, 'D009_Quantidade_OC'), 'grava o item ' . $query . ': ' . json_encode($resposta) . $texto);
}
foreach (array(array('form', 'acaoId=41', $cabecalho, true), array('filha/produtos/41'), array('filha/produtos/41/form', '', $item, true), array('filha/despesas/41'), array('filha/oc/41'), array('filha/grupo/41')) as $pedido) {
    [$status, $resposta, $banco] = $q(...$pedido);
    exigir(($status !== 200 || !$ok($resposta)) && $banco->passos === array(), 'a Quotation de outra empresa é recusada em ' . $pedido[0] . ': ' . json_encode($resposta));
}
[, $resposta, $banco] = pedirJson('imp', 'quotationprodutos', 'form', 'acaoId=72', $item + array('T294_T293_Id' => '40'), true, array(260), $base());
exigir(($resposta['geral'] ?? '') === Gravacao::FORA_DA_TELA && $banco->passos === array(), 'o item de outra empresa: ' . json_encode($resposta));

$daQuotation = array('T294_Id' => '71', 'T294_T293_Id' => '40', 'T294_D009_Id' => '900', 'T294_T225_Id' => '12', 'T294_Quantidade' => '10.00000');
[, $resposta, $banco] = $q('filha/produtos/40/comando/excluir', '', array('chave' => '71', 'confirmado' => 'S'), true, $base(array('SELECT * FROM T294 WHERE' => array($daQuotation))));
exigir($ok($resposta) && $emOrdem($passos($banco), array('T225_Quantidade_Dividido = GREATEST(', 'DELETE FROM T294 ', 'UPDATE T293 SET T293_Flag_Status = ', 'UPDATE T293 SET T293_Valor_VMLE = ')), 'exclui o item e devolve à OC: ' . json_encode($resposta) . $passos($banco));

// Vários de uma vez: pergunta, exclui e audita; o que já está numa PO fica.
$marcados = static fn (array $antes, array $mais = array()): array => $q('filha/produtos/40/comando/excluirMarcados', '', array('chaves' => array('71', '73')) + $mais, true, $base($antes));
$dois = array("'fx_quotation_excluir'" => array(array('NaPo' => '0') + $daQuotation, array('T294_Id' => '73', 'NaPo' => '0') + $daQuotation));
[, $resposta, $banco] = $marcados($dois);
exigir(str_contains($resposta['confirmar'] ?? '', '2 itens') && $banco->passos === array(), 'pergunta antes: ' . json_encode($resposta));
[, $resposta, $banco] = $marcados($dois, array('confirmado' => 'S'));
exigir($ok($resposta) && $emOrdem($passos($banco), array('T225_Quantidade_Dividido = GREATEST(', 'DELETE FROM T294 WHERE T294_Id IN (71, 73)', 'UPDATE T293 SET T293_Valor_VMLE = ', 'COMMIT', 'INSERT INTO T162')) && str_contains($banco->ultima("'fx_quotation_excluir'"), 'FOR UPDATE'), 'exclui os marcados: ' . json_encode($resposta) . $passos($banco));
[, $resposta, $banco] = $marcados(array("'fx_quotation_excluir'" => array(array('NaPo' => '1', 'T294_Codigo_Produto' => 'P10') + $daQuotation, array('NaPo' => '0') + $daQuotation)), array('confirmado' => 'S'));
exigir(($resposta['geral'] ?? '') === 'P10: ' . Excluir::NA_PO && !str_contains($passos($banco), 'DELETE'), 'o que já está na PO fica: ' . json_encode($resposta));

// A Quotation inteira se exclui, com itens e despesas; com PO, não.
[, $resposta, $banco] = $q('comando/excluir', '', array('chave' => '40', 'confirmado' => 'S'), true, $base(array("'fx_quotation_na_po'" => array(), 'SELECT * FROM T293 WHERE' => array(array('T293_Id' => '40')))));
exigir($ok($resposta) && $emOrdem($passos($banco), array('T225_Quantidade_Dividido = GREATEST(', 'DELETE FROM T299 ', 'DELETE FROM T294 ', 'DELETE FROM T293 ')), 'exclui a Quotation: ' . json_encode($resposta) . $passos($banco));
[, $resposta, $banco] = $q('comando/excluir', '', array('chave' => '40', 'confirmado' => 'S'), true, $base(array('SELECT * FROM T293 WHERE' => array(array('T293_Id' => '40')))));
exigir(($resposta['geral'] ?? '') === Regras::COM_PO && $banco->passos === array(), 'com PO não se exclui: ' . json_encode($resposta));

// Os itens da OC aberta do fornecedor: a quantidade na célula e o trazer.
[$status, $lista, $banco] = $q('filha/oc/40');
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T224_D024_Id = (SELECT T293_D024_Id FROM T293 WHERE T293_Id = '40')") && str_contains($sql, 'T224_C004_Id = 3') && str_contains($sql, "T225_Flag_Cancelada") && str_contains($sql, 'T225_Quantidade_Pendente_3(T225_Id)'), 'as OCs abertas do fornecedor: ' . $status . $sql);
$daOc = static fn (array $mais = array()): array => $mais + array('T225_Id' => '12', 'T225_Codigo_Produto' => 'P10', 'T225_D009_Id' => '900', 'T225_D005_Id' => '20', 'T225_D037_Id' => '1', 'T225_Descricao_Produto' => str_repeat('PARAFUSO ', 20), 'T225_Valor_Preco_Unitario' => '2.50000', 'T225_Quantidade_Dividir' => '4.00', 'Disponivel' => '10.00000',
    'Fornecedor' => '55', 'Peso' => '0.5', 'D149_Imposto_Importacao' => '16', 'D149_Importacao_IPI' => '6.5', 'D149_Importacao_PIS' => '2.1', 'D149_Importacao_COFINS' => '9.65');
foreach (array('4,00' => true, '10,01' => false) as $quantidade => $aceita) {
    [, $resposta, $banco] = $q('filha/oc/40/celula', '', array('chave' => '12', 'campo' => 'T225_Quantidade_Dividir', 'valor' => (string) $quantidade), true, $base(array("'fx_disponivel_da_oc'" => array(array('Disponivel' => '10.00000')))));
    exigir($ok($resposta) === $aceita && str_contains($passos($banco), 'UPDATE T225') === $aceita, 'a quantidade ' . $quantidade . ': ' . json_encode($resposta) . $passos($banco));
}
$trazer = static fn (array $linhas): array => $q('filha/oc/40/comando/trazer', '', array('chaves' => array('12')), true, $base(array("'fx_itens_da_oc'" => $linhas, "'fx_quotation_fornecedor'" => array(array('T293_D024_Id' => '55')))));
[, $resposta, $banco] = $trazer(array($daOc()));
$texto = $passos($banco);
exigir($ok($resposta) && $emOrdem($texto, array('INSERT INTO T294 ', 'T225_Quantidade_Dividido = IFNULL(T225_Quantidade_Dividido, 0) + ', 'UPDATE T294 SET T294_Quantidade_Saldo = GREATEST(', 'UPDATE T293 SET T293_Valor_VMLE = ', 'COMMIT', 'INSERT INTO T162')) && str_contains($banco->ultima("'fx_itens_da_oc'"), 'FOR UPDATE'), 'traz da OC: ' . json_encode($resposta) . $texto);
foreach (array("'4.00'", "'2.50000'", "'16'", "'19.5'", "'" . mb_substr(str_repeat('PARAFUSO ', 20), 0, 120) . "'") as $valor) {
    exigir(str_contains($texto, $valor), 'o item leva ' . $valor . ': ' . $texto);
}
[, $resposta, $banco] = $trazer(array($daOc(array('T225_Quantidade_Dividir' => '0.00'))));
exigir($ok($resposta) && str_contains($passos($banco), "'10.00000'"), 'sem quantidade, vai o disponível: ' . $passos($banco));
foreach (array(Trazer::ACIMA => array('T225_Quantidade_Dividir' => '11.00'), Trazer::SEM_SALDO => array('Disponivel' => '0.00000'), Trazer::OUTRO_FORNECEDOR => array('Fornecedor' => '56')) as $motivo => $mais) {
    [, $resposta, $banco] = $trazer(array($daOc($mais)));
    exigir(($resposta['geral'] ?? '') === 'P10: ' . $motivo && !str_contains($passos($banco), 'INSERT'), $motivo . ' ' . json_encode($resposta));
}

// O item que veio da OC muda de quantidade junto com ela: a OC sabe quanto já foi levado.
$alterar = static fn (string $quantidade): array => $q('filha/produtos/40/form', 'acaoId=71', array('T294_Quantidade' => $quantidade) + $item, true, $base(array("'fx_item_da_oc'" => array(array('T294_Quantidade' => '4.00000', 'Disponivel' => '2.000')))));
[, $resposta, $banco] = $alterar('6,000');
exigir($ok($resposta) && str_contains($passos($banco), 'IFNULL(T225_Quantidade_Dividido, 0) + T294_Quantidade - 4, 0) WHERE T294_Id = 71'), 'a OC acompanha o item: ' . json_encode($resposta) . $passos($banco));
[, $resposta, $banco] = $alterar('6,001');
exigir(isset($resposta['erros']['T294_Quantidade']) && $banco->passos === array(), 'o item não passa do disponível da OC: ' . json_encode($resposta));

// A despesa, o pacote e o cálculo, com a conta da PO: 100 do produto, 10 de II e 50 de despesa, em 10 unidades.
$despesa = array('T299_D191_Id' => '8', 'T299_Data' => '28/12/2026', 'T299_Flag_ME' => 'N', 'T299_Cotacao_ME' => '0,0000', 'T299_Valor' => '1.250,5000', 'T299_Flag_Tipo' => 'V', 'T299_Flag_Tipo_Rateio' => 'P');
[, $resposta, $banco] = $q('filha/despesas/40/form', '', $despesa, true, $base(array('AS proxima' => array(array('proxima' => '4')))));
exigir($ok($resposta) && str_contains($passos($banco), 'INSERT INTO T299 ') && str_contains($passos($banco), "'1250.5000'") && str_contains($passos($banco), 'T299_Ordem = 4'), 'lança a despesa: ' . json_encode($resposta) . $passos($banco));
[, $resposta, $banco] = $q('filha/despesas/40/comando/pacote', '', array('pacote' => '4'), true);
exigir($ok($resposta) && str_contains($passos($banco), "UPDATE T293 SET T293_D190_Id = '4' WHERE T293_Id = '40'") && str_contains($passos($banco), 'INSERT INTO T299 (T299_T293_Id') && !str_contains($passos($banco), 'T300'), 'aplica o pacote: ' . json_encode($resposta) . $passos($banco));
[, $resposta, $banco] = $q('comando/calcular', '', array('chave' => '40'), true);
exigir($ok($resposta) && str_contains($resposta['mensagem'], '160,00') && preg_match("/UPDATE T294 SET .*T294_Valor_Custo_Final_Unitario = '16(\.0+)?'.* WHERE T294_Id = '71' AND T294_T293_Id = '40'/", $passos($banco)) === 1, 'calcula o custo por item: ' . json_encode($resposta) . $passos($banco));
[, $resposta] = $q('comando/calcular', '', array('chave' => '40'), true, $base(array("'fx_quotation_calculo_itens'" => array())));
exigir(str_contains($resposta['geral'] ?? '', 'Quotation') && !str_contains($resposta['geral'], 'D.I.') && !str_contains($resposta['geral'], 'PO'), 'a recusa fala da Quotation: ' . json_encode($resposta));

// Duplicar para outro fornecedor: a mesma lista de itens, no mesmo grupo, sem PO nem OC de origem.
$duplicar = static fn (string $fornecedor): array => $q('comando/duplicar', '', array('chave' => '40', 'fornecedor' => $fornecedor), true, $base(array("'fx_quotation_fornecedor'" => array(array('T293_D024_Id' => '55')))));
[, $resposta, $banco] = $duplicar('56');
$texto = $passos($banco);
exigir($ok($resposta) && ($resposta['abrir']['rota'] ?? '') === '/fx/imp/quotation/' && $emOrdem($texto, array('SET T293_Grupo = T293_Id', 'INSERT INTO T293 ', 'INSERT INTO T294 ', 'COMMIT', 'INSERT INTO T162')) && str_contains($texto, 'T293_Grupo'), 'duplica no mesmo grupo: ' . json_encode($resposta) . $texto);
exigir(!str_contains($texto, 'T294_T225_Id') && !str_contains($texto, 'T293_Flag_Status') && !str_contains($texto, 'T294_Codigo_Produto_Fornecedor'), 'não leva a OC, o status nem o código do outro fornecedor: ' . $texto);
[, , $banco] = $duplicar('55');
exigir(str_contains($passos($banco), 'T294_Codigo_Produto_Fornecedor'), 'para o mesmo fornecedor, o código vai: ' . $passos($banco));
[, $resposta, $banco] = $duplicar('');
exigir(isset($resposta['erros']['fornecedor']) && $banco->passos === array(), 'o fornecedor é obrigatório: ' . json_encode($resposta));

// Comparar: os itens das Quotations do grupo, um produto embaixo do outro, com o menor custo.
[$status, $lista, $banco] = $q('filha/grupo/40');
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && array_diff(array('Quotation', 'Fornecedor', 'Código', 'Quantidade', 'Unitário ME', 'Unitário R$', 'Custo unit R$', 'Menor custo'), array_column($lista['colunas'], 'rotulo')) === array(), 'as colunas da comparação: ' . json_encode($lista['colunas'] ?? $lista));
exigir(in_array('Cálculo', array_column($lista['colunas'], 'rotulo'), true) && preg_match('/T293_Id NOT IN \(\d+(, \d+)*\) AND T294_Valor_Custo_Final_Unitario = \(SELECT MIN.*C\.T293_Id NOT IN \(/', $sql) === 1, 'o cálculo velho não disputa o menor custo: ' . $sql);
exigir(preg_match("/P\.T293_Grupo = G\.T293_Grupo WHERE P\.T293_Id = '40' AND G\.T293_Grupo > 0/", $sql) === 1 && str_contains($sql, 'T293_C004_Id = 3') && str_contains($sql, 'ORDER BY T294_Codigo_Produto'), 'só o grupo: ' . $sql);

// Gerar PO: a quantidade na célula, até o saldo.
$daGeracao = static fn (array $mais = array()): array => $mais + array('T294_Id' => '71', 'T294_Codigo_Produto' => 'P10', 'T294_Quantidade_Saldo' => '10.50000', 'T294_Quantidade_PO' => '4', 'Encerrado' => 'N', 'SemPedido' => '0',
    'T293_Id' => '40', 'T293_Ordem_Compra' => '', 'T293_D024_Id' => '9', 'T293_D044_Id' => '2', 'Fornecedor' => 'ACME', 'Despesas' => '0');
$outra = static fn (array $mais = array()): array => $daGeracao($mais + array('T294_Id' => '73', 'T294_Codigo_Produto' => 'P20', 'T293_Id' => '42'));
$gerarpo = static fn (string $caminho = '', array $post = array(), ?array $linhas = null, array $permissoes = array(260, 261), ?BancoFalso $banco = null): array
    => pedirJson('imp', 'gerarpo', $caminho, '', $post, $post !== array(), $permissoes, $banco ?? $base(array("'fx_gerar_po'" => $linhas ?? array($daGeracao()), "'fx_saldo_do_item'" => array(array('T294_Quantidade_Saldo' => '10.50000')))));
[$status, $lista, $banco] = $gerarpo();
exigir($status === 200 && isset(array_column($lista['colunas'], null, 'id')['T294_Quantidade_PO']['editavel']) && str_contains($banco->ultima('LIMIT'), 'T294_Quantidade_Saldo > 0') && str_contains($banco->ultima('LIMIT'), 'T293_C004_Id = 3'), 'os itens com saldo: ' . $status . $banco->ultima('LIMIT'));
foreach (array('10' => null, '11' => DaGeracao::ACIMA, '4,5' => DaGeracao::INTEIRA) as $valor => $recusa) {
    [, $resposta, $banco] = $gerarpo('celula', array('chave' => '71', 'campo' => 'T294_Quantidade_PO', 'valor' => (string) $valor));
    exigir($ok($resposta) === ($recusa === null) && ($resposta['erro'] ?? null) === $recusa && str_contains($passos($banco), 'UPDATE T294') === ($recusa === null), 'a célula ' . $valor . ': ' . json_encode($resposta));
}
$gerar = static fn (?array $linhas = null, array $mais = array('confirmado' => 'S'), array $permissoes = array(260, 261), ?BancoFalso $banco = null): array
    => $gerarpo('comando/gerar', array('chaves' => array_column($linhas ?? array($daGeracao()), 'T294_Id')) + $mais, $linhas, $permissoes, $banco);
[, $resposta, $banco] = $gerar(array($daGeracao(), $outra(array('T294_Quantidade_PO' => '0', 'Despesas' => '2'))), array());
exigir(($resposta['confirmar'] ?? '') === 'Gerar a PO de ACME com 2 itens (Quotation 40, Quotation 42)? Sem quantidade informada, vai o saldo inteiro de: P20 (10,5). O cabeçalho e as despesas da PO vêm da Quotation 40.' && $banco->passos === array(), 'a pergunta: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));

// Gera: a PO pendente, com as despesas, os itens na quantidade pedida, e o saldo e o status da Quotation, numa transação.
[, $resposta, $banco] = $gerar(array($daGeracao(), $outra()));
$texto = $passos($banco);
exigir($ok($resposta) && ($resposta['abrir']['rota'] ?? '') === '/fx/imp/po/' && str_contains($banco->ultima("'fx_gerar_po'"), 'FOR UPDATE'), 'gera: ' . json_encode($resposta) . $texto);
exigir($emOrdem($texto, array('INSERT INTO T295 ', 'UPDATE T295 SET T295_C004_Id = 3', 'INSERT INTO T300 ', 'INSERT INTO T296 ', 'UPDATE T295 SET T295_Valor_Total = ', 'UPDATE T294 SET T294_Quantidade_Saldo = GREATEST(', 'UPDATE T293 SET T293_Flag_Status = ', 'UPDATE T294 SET T294_Quantidade_PO = 0', 'COMMIT', 'INSERT INTO T162')), 'a ordem: ' . $texto);
exigir(substr_count($texto, 'INSERT INTO T295 ') === 1 && str_contains($texto, 'IF(T294_Quantidade_PO > 0, T294_Quantidade_PO, T294_Quantidade_Saldo)') && !str_contains($texto, 'T293_Data_Estoque') && !str_contains($texto, 'T294_T225_Id'), 'uma PO, com a quantidade pedida: ' . $texto);
exigir(preg_match('/INSERT INTO T296 \((.*?)\) SELECT (.*) FROM T294/', $texto, $sql) === 1 && str_contains($sql[1], 'T296_T294_Id') && str_contains($sql[2], 'T294_Aliquota_Imposto_Importacao'), 'o item guarda a Quotation de origem: ' . $texto);
[, $resposta] = $gerar(null, permissoes: array(260));
exigir($ok($resposta) && !isset($resposta['abrir']), 'sem a 261 gera e não abre: ' . json_encode($resposta));

foreach (array(
    'passa do saldo (10,5)' => array($daGeracao(array('T294_Quantidade_PO' => '11'))),
    'não tem saldo' => array($daGeracao(array('T294_Quantidade_Saldo' => '0', 'T294_Quantidade_PO' => '0'))),
    'não tem saldo para gerar a PO' => array($daGeracao(array('Encerrado' => 'S'))),
    Gerar::SEM_PEDIDO => array($daGeracao(array('SemPedido' => '1'))),
    Gerar::SEM_FORNECEDOR => array($daGeracao(array('T293_D024_Id' => '0'))),
    Gerar::FORNECEDORES => array($daGeracao(), $outra(array('T293_D024_Id' => '8'))),
    Gerar::MOEDAS => array($daGeracao(), $outra(array('T293_D044_Id' => '3'))),
) as $motivo => $linhas) {
    [, $resposta, $banco] = $gerar($linhas);
    exigir(!$ok($resposta) && str_contains($resposta['geral'] ?? '', $motivo) && !str_contains($passos($banco), 'INSERT') && !str_contains($passos($banco), 'COMMIT'), 'recusa ' . $motivo . ': ' . json_encode($resposta));
}
foreach (array('INSERT INTO T300 ', 'INSERT INTO T296 ', 'UPDATE T294 SET T294_Quantidade_Saldo') as $trecho) {
    $falha = $base(array("'fx_gerar_po'" => array($daGeracao())));
    $falha->recusar = array($trecho);
    [, $resposta, $banco] = $gerar(null, banco: $falha);
    exigir(($resposta['geral'] ?? '') === Gerar::FALHA && str_contains($passos($banco), 'ROLLBACK') && !str_contains($passos($banco), 'COMMIT'), 'falha em ' . $trecho . ': ' . json_encode($resposta));
}

// Cancelar a PO devolve o saldo à Quotation: a cancelada não conta.
$pendente = $base(array("'fx_po_situacao'" => array(array('T295_Flag_Status' => '0', 'T295_Valor_Total' => '10.00', 'T295_Liberou_Alcada_Valor_Total' => '0.00', 'DIs' => '0'))));
[, $resposta, $banco] = pedirJson('imp', 'po', 'comando/cancelar', '', array('chave' => '50'), true, array(261), $pendente);
$texto = $passos($banco);
exigir($ok($resposta) && $emOrdem($texto, array('UPDATE T295 SET T295_Flag_Status = 6', 'UPDATE T294 SET T294_Quantidade_Saldo = GREATEST(', 'UPDATE T293 SET T293_Flag_Status = ', 'COMMIT')) && str_contains($texto, 'T295_Flag_Status, 0) != 6') && str_contains($texto, 'T296_T295_Id = 50'), 'cancelar devolve o saldo: ' . json_encode($resposta) . $texto);

// O status novo da Quotation entra no histórico, ao gerar e ao cancelar.
$situacao = array("'fx_quotation_situacao'" => array(array('T293_Id' => '40', 'T293_Flag_Status' => '4')));
[, , $banco] = $gerar(null, banco: $base($situacao + array("'fx_gerar_po'" => array($daGeracao()))));
exigir(str_contains($passos($banco), 'gerar PO: status 4'), 'audita o status ao gerar: ' . $passos($banco));
$pendente = $base($situacao + array("'fx_po_situacao'" => array(array('T295_Flag_Status' => '0', 'T295_Valor_Total' => '10.00', 'T295_Liberou_Alcada_Valor_Total' => '0.00', 'DIs' => '0'))));
[, , $banco] = pedirJson('imp', 'po', 'comando/cancelar', '', array('chave' => '50'), true, array(261), $pendente);
exigir(str_contains($passos($banco), 'cancelar a PO 50: status 4'), 'audita o status ao cancelar: ' . $passos($banco));

// Do item da D.I. se vai à PO e à Quotation de origem (história 64).
$origem = static fn (array $linha, array $permissoes = array(49, 260, 261)): array => pedirJson('imp', 'diprodutos', 'form', 'acaoId=31', permissoes: $permissoes, banco: $base(array("'fx_origem_do_item'" => array($linha))));
[, $ficha] = $origem(array('PO' => '50', 'Quotation' => '40'));
$comandos = array_column($ficha['comandos'] ?? array(), null, 'nome');
exigir(isset($comandos['abrirPo'], $comandos['abrirQuotation']) && ($comandos['abrirPo']['permitido']['permitido'] ?? false) === true && ($comandos['abrirQuotation']['permitido']['permitido'] ?? false) === true, 'os comandos de origem: ' . json_encode($ficha['comandos'] ?? $ficha));
[, $ficha] = $origem(array('PO' => null, 'Quotation' => null));
exigir((array_column($ficha['comandos'], null, 'nome')['abrirPo']['permitido']['motivo'] ?? '') === 'O item não veio de uma PO.', 'sem PO, diz o motivo');
[, $resposta] = pedirJson('imp', 'diprodutos', 'comando/abrirQuotation', '', array('chave' => '31'), true, array(49, 260), $base(array("'fx_origem_do_item'" => array(array('PO' => '50', 'Quotation' => '40')))));
exigir(($resposta['abrir'] ?? null) === array('chave' => '40', 'titulo' => 'Quotation', 'rota' => '/fx/imp/quotation/'), 'abre a Quotation: ' . json_encode($resposta));

echo "ok\n";
