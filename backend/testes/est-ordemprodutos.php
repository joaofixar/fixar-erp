<?php

// Ticket 22, parte 2: os produtos da OC (est/ordemprodutos), lista filha da ficha de est/ordens:
// est016grid02, est016form02 e est016FormProdutosEditar (src/hardness3/prog/est/est016), o
// EST016::incluirProduto e os gatilhos e a trava da configuracoes/T225.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Ordemprodutos\Itens;
use Fx\Prog\Est\Ordemprodutos\Tela;
use Fx\Prog\Est\Ordens\Regras as DaOrdem;

// A OC 500 é da empresa 3, do fornecedor 55; o item 81 é dela.
$doItem = array('T225_Id' => '81', 'T225_T224_Id' => '500', 'T225_D009_Id' => '900', 'T225_D006_Id' => '1102', 'T225_Flag_Origem_Produto' => '0',
    'T224_Id' => '500', 'T224_D024_Id' => '55', 'T224_C004_Id' => '3', 'T224_Flag_ACP' => '6', 'T224_Flag_Calcular_IPI' => 'S',
    'T224_Flag_Calcular_ICMS' => 'S', 'T224_Flag_Calcular_ST' => 'S', 'D018_UF' => 'SP', 'D053_Aliquota_ICMS_Compra' => '12',
    'D001_Codigo_Produto' => 'P10', 'D001_Peso_Unitario_Kg' => '0.5', 'D024_Situacao_Tributaria_PIS_COFINS' => '');
// $antes: respostas que valem antes das de base (o BancoFalso fica com a primeira que casa).
$ordem = static fn (array $antes = array(), array $cabecalho = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('T225_D009_Id, T225_D006_Id, T225_Flag_Origem_Produto', array($doItem))
    ->quando('AS quantidadeNota', array(array('T224_Flag_Status' => '0', 'pedidos' => '0', 'nota' => null, 'quantidadeNota' => null)))
    ->quando('AS pedidos FROM T224', array(array('T224_Flag_Status' => '0', 'pedidos' => '0')))
    ->quando('SELECT T225_T224_Id, T225_D009_Id, T224_D024_Id', array(array('T225_T224_Id' => '500', 'T225_D009_Id' => '900', 'T224_D024_Id' => '55', 'T224_Flag_Lista_Preco' => '',
        'D009_D049_Id' => '9', 'D009_Quantidade_Estoque_Liquido' => '4.500', 'D009_Valor_Custo_Unitario' => null)))
    ->quando('SELECT T225_Id, T225_T224_Id FROM T225', array(array('T225_Id' => '81', 'T225_T224_Id' => '500')))
    ->quando('SELECT T225_T224_Id FROM T225', array(array('T225_T224_Id' => '500')))
    ->quando('SELECT D024_Flag_Lista_Preco', array(array('D024_Flag_Lista_Preco' => '2')))
    ->quando('D041_Valor_Preco_Revenda', array(array('D009_Preco_1' => '0', 'D009_Preco_2' => '3.2', 'D009_Preco_3' => '0', 'D041_Valor_Base' => '9')))
    ->quando('T224_Flag_Lista_Preco FROM T224', array($cabecalho + array('T224_D024_Id' => '55', 'T224_Flag_Destino_Produto' => '2', 'T224_C004_Id' => '3', 'T224_D006_Id' => '12', 'T224_Flag_ACP' => '6', 'T224_Flag_Lista_Preco' => '')))
    ->quando('D083_Codigo_Produto_Fornecedor, D049_Origem_Mercadoria', array(array('D001_Codigo_Produto' => 'P10', 'D001_Descricao_Produto' => 'PARAFUSO', 'D082_Marca' => 'FIXAR',
        'D001_D037_Id' => '1', 'D083_Codigo_Produto_Fornecedor' => 'F-10', 'D049_Origem_Mercadoria' => '0', 'ncm' => '20', 'ipi' => '5',
        'D009_Quantidade_Estoque_Liquido' => '4', 'D009_Quantidade_Estoque_Loja' => '3', 'D009_Quantidade_OC' => '0', 'D009_Quantidade_Estoque_Fora' => '0')))
    ->quando('FROM D145', array(array('D145_Id' => '1', 'D145_D006_Id' => '1102', 'qtdeRegras' => '1', 'D145_Dentro_Fora_Estado' => 'D')))
    ->quando('WHERE D024_Id=55', array(array('D018_Id' => '10', 'C004_D018_Id' => '10', 'D024_Flag_Contribuinte' => '1', 'D024_D006_Id' => '0')))
    ->quando('FROM D006 LEFT JOIN D059', array(array('D006_Id' => '1102', 'D059_Id' => '1', 'D059_Codigo_ST' => '00', 'D088_Codigo_ST' => '50', 'D006_Flag_Substituicao_Tributaria' => 'N')))
    ->quando('D009_IPI_compra', array(array('D005_Id' => '20', 'D005_Classificacao_Fiscal' => '73181500', 'Aliquota_IPI' => '5', 'Percentual_Reducao_IPI' => '0',
        'D149_Regras_MVA_Compra' => 'ICM SP 7', 'D149_Aliquota_PIS' => '1.65', 'D049_Origem_Mercadoria' => '0', 'D009_Origem_Mercadoria' => '')));

// A ficha da OC leva os produtos ao lado.
[$status, $ficha] = pedirJson('est', 'ordens', 'form', 'acaoId=500', permissoes: array(171), banco: $ordem());
exigir($status === 200 && ($ficha['filhas'][0]['rota'] ?? '') === '/fx/est/ordens/filha/produtos/500/' && ($ficha['filhas'][0]['edicao'] ?? '') === 'aoLado', 'a ficha leva os produtos: ' . json_encode($ficha['filhas'] ?? $ficha));

// A lista: os itens da OC e da empresa, na ordem do item (grid.php:321-327).
[$status, $lista, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500', permissoes: array(171), banco: $ordem());
exigir($status === 200, 'a lista abre: ' . $status . ' ' . json_encode($lista));
exigir(array_slice(array_column($lista['colunas'], 'rotulo'), 0, 8) === array('It', 'Código', 'Sub-item', 'Cód.Forn', 'Produto', 'Marca', 'TP', 'CFOP'), 'as colunas do est016grid02: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T225_T224_Id') && str_contains($sql, "'500'") && str_contains($sql, 'T224_C004_Id = 3') && str_contains($sql, 'ORDER BY T225_Item, T225_Id'), 'da OC e da empresa: ' . $sql);
[$status] = pedirJson('est', 'ordens', 'filha/produtos/500', permissoes: array(), banco: $ordem());
exigir($status === 403, 'sem a C029 171: ' . $status);

// Escolher o produto preenche o item (atualizarCamposProdutos, form_func-ajax.php:309-433).
[, $calculo, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/form/calcular', post: array('campo' => 'T225_D009_Id', 'T225_D009_Id' => '900', 'T225_T224_Id' => '500'), envio: true, permissoes: array(171), banco: $ordem());
$v = $calculo['valores'] ?? array();
exigir(($v['T225_D006_Id'] ?? '') === '1102' && ($v['T225_Descricao_Produto'] ?? '') === 'PARAFUSO' && ($v['T225_D005_Id'] ?? '') === '20'
    && ($v['T225_Codigo_Substituto'] ?? '') === 'F-10' && ($v['T225_Flag_Destino_Produto'] ?? '') === '2' && ($v['fx_estoqueTotal'] ?? '') === '7,00', 'o produto: ' . json_encode($calculo));
// cad002RetornaPrecoCompra: sem lista na OC vale a do fornecedor (2, D009_Preco_2).
exigir(($v['T225_Valor_Preco_Unitario'] ?? '') === '3,2000', 'o preço da lista do fornecedor: ' . json_encode($v));

// Incluir (incluirProduto, EST016.php:2583-2967).
$item = array('T225_D009_Id' => '900', 'T225_Descricao_Produto' => 'PARAFUSO', 'T225_Quantidade' => '10,000', 'T225_D037_Id' => '1', 'T225_Valor_Preco_Unitario' => '2,5000',
    'T225_D005_Id' => '20', 'T225_D006_Id' => '1102', 'T225_Flag_Origem_Produto' => '0', 'T225_Codigo_Substituto' => 'F-10');
[, $resposta, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: $item, envio: true, permissoes: array(171), banco: $ordem());
exigir(($resposta['ok'] ?? false) === true, 'inclui: ' . json_encode($resposta));
exigir(str_starts_with($banco->passos[0] ?? '', 'INSERT INTO T225 ') && str_contains($banco->passos[0], "'500'"), 'grava na OC da rota: ' . ($banco->passos[0] ?? ''));
$passos = implode("\n", $banco->passos);
foreach (array('T225_C004_Id = 3, T225_D024_Id = T224_D024_Id, T225_Item = 9999', "T225_Valor_Preco_Original = '3.2000'",
    "T225_Percentual_Desconto = (1 - T225_Valor_Preco_Unitario / '3.2000') * 100", 'LEFT JOIN D049 ON D049_Id = 9 LEFT JOIN D001', 'T225_Quantidade_Estoque = 4.500', 'T225_Valor_Custo_Unitario = NULL',
    'T225_Aliquota_ICMS = 7', 'T224_Aliquota_ICMS = 7', 'T225_Aliquota_IPI = 5', "T225_Classificacao_Fiscal = '73181500'", 'T225_Flag_ST = D006_Flag_Substituicao_Tributaria',
    'T225_Aliquota_PIS = if(D149_Aliquota_PIS>0', 'INSERT INTO T225A (T225A_T225_Id', 'ON DUPLICATE KEY UPDATE', 'INSERT INTO D083',
    "CALL T225_Gravar_Totalizacao('1')", "CALL T224_Gravar_Totalizacao_3('500')", 'SET T225_Item = (@fx_item := @fx_item + 1) WHERE T225_T224_Id = 500') as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de incluir sem ' . $trecho . ': ' . $passos);
}
// T225.php:62: a OC sem CFOP recebe o do item.
exigir(str_contains($passos, 'SET T224_D006_Id = T225_D006_Id WHERE T225_Id = 1 AND (T224_D006_Id IS NULL OR T224_D006_Id <= 0)'), 'o CFOP do item na OC sem CFOP: ' . $passos);
exigir(!str_contains($passos, 'T225_Valor_Preco_Bruto') && !str_contains($passos, 'T189'), 'sem o bruto (C031) e sem a T189: ' . $passos);
// Sem a leitura depois do INSERT, o item ficaria sem custo, alíquota e total (Gravacao.php:129-141).
[, $resposta, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: $item, envio: true, permissoes: array(171), banco: $ordem(array(
    'SELECT T225_T224_Id, T225_D009_Id, T224_D024_Id' => static fn (): bool => false,
)));
exigir(($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') !== '' && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'leitura recusada depois de incluir desfaz: ' . json_encode(array($resposta, $banco->passos)));
[, $resposta, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: $item, envio: true, permissoes: array(171), banco: $ordem(array(
    'SELECT T225_T224_Id, T225_D009_Id, T224_D024_Id' => array(),
)));
exigir(($resposta['ok'] ?? true) === false && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'item sumido depois de incluir desfaz: ' . json_encode(array($resposta, $banco->passos)));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: array('T225_Quantidade' => '0') + $item, envio: true, permissoes: array(171), banco: $ordem());
exigir(isset($resposta['erros']['T225_Quantidade']), 'quantidade maior que zero (T225.php): ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: array('T225_D006_Id' => '') + $item, envio: true, permissoes: array(171), banco: $ordem());
exigir(isset($resposta['erros']['T225_D006_Id']), 'CFOP selecionado (T225.php): ' . json_encode($resposta));

// Incluir na OC aprovada: só a alçada 4; com pedido, nunca (T225.php:135-148).
$aprovada = array('AS pedidos FROM T224' => array(array('T224_Flag_Status' => '1', 'pedidos' => '0')));
[, $resposta, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: $item, envio: true, permissoes: array(171, 199), banco: $ordem($aprovada));
exigir(($resposta['geral'] ?? '') === DaOrdem::APROVADA && $banco->passos === array(), 'aprovada recusa a inclusão, mesmo com a 199: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: $item, envio: true, permissoes: array(171), banco: $ordem(array('AS pedidos FROM T224' => array(array('T224_Flag_Status' => '0', 'pedidos' => '1')))));
exigir(($resposta['geral'] ?? '') === DaOrdem::COM_PEDIDO, 'com pedido recusa: ' . json_encode($resposta));

// Alterar (updateAfter, T225.php:83-107): o preço segue o digitado, totaliza e grava o código no fornecedor.
[, $resposta, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', $item, true, array(171), $ordem());
exigir(($resposta['ok'] ?? false) === true, 'altera: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array('T225_Valor_Preco_Sem_Desconto_Unitario = T225_Valor_Preco_Unitario', "CALL T225_Gravar_Totalizacao('81')", "CALL T224_Gravar_Totalizacao_3('500')", "D083_Flag_Cliente = 'S'") as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de alterar sem ' . $trecho . ': ' . $passos);
}

// A trava por campo (T225.php:125-181): com a NF-e travada, a quantidade até a da nota passa; o resto não; a observação, sempre.
$mudou = static fn (array $campos): array => array('COALESCE(T225_' => static fn (string $sql): array => array(array_fill_keys($campos, '0')));
$comNota = array('AS quantidadeNota' => array(array('T224_Flag_Status' => '0', 'pedidos' => '0', 'nota' => '1234', 'quantidadeNota' => '10')));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', $item, true, array(171), $ordem($mudou(array('T225_Quantidade')) + $comNota));
exigir(($resposta['ok'] ?? false) === true, 'a quantidade igual à da nota passa: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', array('T225_Quantidade' => '12,000') + $item, true, array(171), $ordem($mudou(array('T225_Quantidade')) + $comNota));
exigir(str_contains($resposta['geral'] ?? '', 'NF-e 1234 vinculada a OC, para editar a QTDE'), 'a quantidade maior que a da nota não: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', $item, true, array(171), $ordem($mudou(array('T225_Valor_Preco_Unitario')) + $comNota));
exigir(($resposta['geral'] ?? '') === 'Não é possível alterar OC vinculada a NF-e 1234 já finalizada.', 'outro campo com NF-e: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', $item, true, array(171), $ordem($comNota + array('AS quantidadeNota' => array())));
exigir(($resposta['ok'] ?? false) === true, 'sem mudança fora das observações, passa: ' . json_encode($resposta));
$aprovadaNoItem = array('AS quantidadeNota' => array(array('T224_Flag_Status' => '1', 'pedidos' => '0', 'nota' => null, 'quantidadeNota' => null)));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', $item, true, array(171), $ordem($mudou(array('T225_Valor_Preco_Unitario')) + $aprovadaNoItem));
exigir(($resposta['geral'] ?? '') === DaOrdem::APROVADA, 'aprovada recusa a alteração: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/form', 'acaoId=81', $item, true, array(171, 199), $ordem($mudou(array('T225_Valor_Preco_Unitario')) + $aprovadaNoItem));
exigir(($resposta['ok'] ?? false) === true, 'com a 199 altera: ' . json_encode($resposta));

// Excluir: a mesma trava; depois totaliza e renumera a OC.
[, $resposta] = pedirJson('est', 'ordens', 'filha/produtos/500/comando/excluir', post: array('chave' => '81'), envio: true, permissoes: array(171), banco: $ordem(array('SELECT * FROM T225 WHERE' => array($doItem)) + $aprovadaNoItem));
exigir(($resposta['geral'] ?? '') === DaOrdem::APROVADA, 'aprovada recusa a exclusão: ' . json_encode($resposta));
[, $resposta, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/comando/excluir', post: array('chave' => '81', 'confirmado' => 'S'), envio: true, permissoes: array(171), banco: $ordem(array('SELECT * FROM T225 WHERE' => array($doItem))));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'DELETE FROM T225') && str_contains($passos, "CALL T224_Gravar_Totalizacao_3('500')"), 'exclui e totaliza: ' . json_encode($resposta) . ' ' . $passos);

// Serviços do produto (EST016.php:2970-3062): D135 vira T230, e o cadastro vira processo e material.
// Sem D001_Id (a resposta de base) não copia nada: o incluir acima não ganha INSERT INTO T230.
[, $resposta, $banco] = pedirJson('est', 'ordens', 'filha/produtos/500/form', post: $item, envio: true, permissoes: array(171), banco: $ordem(array(
    'fx_servico_produto' => array(array('D001_Id' => '40')),
    'D135_D001_Id' => array(array('D135_D112_Id' => '4', 'D112_D110_Id' => '2', 'D112_Titulo' => 'REVISAO', 'D112_Descricao' => 'Revisao geral', 'D112_Tempo_Estimado' => '01:30:00', 'D112_Valor_Unitario' => '150')),
    'D113_D112_Id' => array(array('D113_Titulo' => 'Desmontar', 'D113_Descricao' => 'Abrir')),
    'D114_D112_Id' => array(array('D114_D037_Id' => '1', 'D114_D009_Id' => '900', 'D114_Quantidade' => '2')),
)));
exigir(($resposta['ok'] ?? false) === true, 'inclui o produto com servico: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array(
    "INSERT INTO T230 (T230_T224_Id, T230_D112_Id, T230_D110_Id, T230_T225_Id, T230_Titulo, T230_Descricao, T230_Tempo_Estimado, T230_Quantidade, T230_Status, T230_Valor_Unitario, T230_Valor_Total) VALUES ('500', '4', '2', '1', 'REVISAO', 'Revisao geral', '01:30:00', '1', 'P', '150', '150')",
    'SET @fx_t230 = LAST_INSERT_ID()',
    "INSERT INTO T148 (T148_T230_Id, T148_Titulo, T148_Descricao) VALUES (@fx_t230, 'Desmontar', 'Abrir')",
    "INSERT INTO T149 (T149_D037_Id, T149_D009_Id, T149_T230_Id, T149_Quantidade) VALUES ('1', '900', @fx_t230, '2')",
) as $trecho) {
    exigir(str_contains($passos, $trecho), 'copia do produto sem ' . $trecho . ': ' . $passos);
}
exigir(!str_contains($passos, 'T231'), 'sem o veiculo: ' . $passos);
exigir(strpos($passos, 'INSERT INTO T230') < strpos($passos, "CALL T224_Gravar_Totalizacao_3('500')"), 'a totalizacao da OC ve o servico: ' . $passos);

// Atualizar CFOP e alíquotas dos marcados (est016atualizarCFOP, EST016.php:4889; atualizarAliquotasPedidos, 1358).
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array(Tela::RECALCULAR), 'o comando na lista: ' . json_encode($lista['comandos'] ?? null));
$marcado = array('T224_Flag_Devolucao' => 'N', 'D001_Flag_Pre_Cadastro' => 'N', 'D001_D037_Id' => '1', 'T225_Codigo_Produto' => 'P10', 'T225_Flag_Destino_Produto' => '2') + $doItem;
$recalcular = static fn (array $antes = array(), array $permissoes = array(171), array $chaves = array('81'), array $recusar = array()): array => (static function () use ($ordem, $marcado, $antes, $permissoes, $chaves, $recusar): array {
    $banco = $ordem($antes + array('T224_Flag_Devolucao' => array($marcado), 'SELECT * FROM T225 WHERE' => static function () use (&$leitura): array {
        return array(array('T225_Id' => '81', 'T225_Aliquota_ICMS' => $leitura++ === null ? '12' : '7'));
    }));
    $banco->recusar = $recusar;
    return pedirJson('est', 'ordens', 'filha/produtos/500/comando/' . Tela::RECALCULAR, post: array('chaves' => $chaves), envio: true, permissoes: $permissoes, banco: $banco);
})();
[, $resposta, $banco] = $recalcular();
exigir(($resposta['ok'] ?? false) === true, 'recalcula: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array("T225_D006_Id = '1102', T225_Flag_Pre_Cadastro = 'N', T225_D037_Id = IFNULL('1', T225_D037_Id) WHERE", 'T225_Aliquota_ICMS = 7', 'INSERT INTO T225A', "CALL T225_Gravar_Totalizacao('81')", "CALL T224_Gravar_Totalizacao_3('500')", 'COMMIT', 'INSERT INTO T162') as $trecho) {
    exigir(str_contains($passos, $trecho), 'recalcular sem ' . $trecho . ': ' . $passos);
}
exigir(!str_contains($passos, 'Preco_Unitario =') && !str_contains($passos, 'D009_Preco'), 'não mexe em preço (ticket 35): ' . $passos);
[$status] = $recalcular(permissoes: array());
exigir($status === 403, 'recalcular sem a C029 171: ' . $status);
$falhou = static fn (): bool => false;
$recusas = array(
    'devolução' => array(array('T224_Flag_Devolucao' => array(array('T224_Flag_Devolucao' => 'S') + $marcado)), Itens::DEVOLUCAO),
    'aprovada' => array($aprovadaNoItem, DaOrdem::APROVADA),
    'com NF-e' => array($comNota, 'Não é possível alterar OC vinculada a NF-e 1234 já finalizada.'),
    'de outra empresa' => array(array('T224_Flag_Devolucao' => array()), Itens::NAO_ACHADO),
    'sem dados fiscais' => array(array('D009_IPI_compra' => array()), 'Não foram encontrados dados fiscais para o produto P10.'),
    'sem CFOP' => array(array('FROM D145' => array()), 'Não foi possível achar o CFOP de compra do produto P10.'),
    'falha nos itens' => array(array('T224_Flag_Devolucao' => $falhou), Itens::FALHA),
    'falha na trava' => array(array('AS quantidadeNota' => $falhou), Itens::FALHA),
    'falha nas regras de CFOP' => array(array('FROM D145' => $falhou), 'Não foi possível achar o CFOP de compra do produto P10.'),
    'falha no item' => array(array('T225_D009_Id, T225_D006_Id, T225_Flag_Origem_Produto' => $falhou), Itens::FALHA),
    'falha no CFOP' => array(array('FROM D006 LEFT JOIN D059' => $falhou), Itens::FALHA),
    'falha no produto' => array(array('D009_IPI_compra' => $falhou), Itens::FALHA),
    'falha no antes' => array(array('SELECT * FROM T225 WHERE' => $falhou), Itens::FALHA),
);
foreach ($recusas as $caso => [$antes, $mensagem]) {
    [, $resposta, $banco] = $recalcular($antes);
    exigir(($resposta['geral'] ?? '') === $mensagem && $banco->passos === array(), 'recalcular, ' . $caso . ': ' . json_encode($resposta) . implode("\n", $banco->passos));
}
[, $resposta, $banco] = $recalcular(chaves: array('81', 'x'));
exigir(($resposta['ok'] ?? true) === false && $banco->passos === array(), 'chave inválida: ' . json_encode($resposta));
[, $resposta, $banco] = $recalcular(recusar: array('INSERT INTO T225A'));
exigir(($resposta['geral'] ?? '') === Itens::FALHA && end($banco->passos) === 'ROLLBACK' && !in_array('COMMIT', $banco->passos, true), 'gravação recusada desfaz: ' . json_encode($banco->passos));

echo "ok\n";
