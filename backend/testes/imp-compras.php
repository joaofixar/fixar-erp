<?php

// comex/13: Compras internacionais (imp/compras e as de emergência) e o menu Importação, pela rota JSON: as listas, a
// quantidade a comprar, a geração da Quotation, a junção dos iguais, a PO dos cotados e as abas por permissão.
// No Hardness, est019 (src/hardness3/prog/est/est019) e EST019.php; o menu, imp003/tab.php:14-31.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Comex\Compra;
use Fx\Prog\Est\Emergencia\Escrita;
use Fx\Prog\Imp\Compras\Gerar;
use Fx\Prog\Imp\Compras\Regras;

$ligadas = array('C031' => array('desabilitarCotacaoEmergenciaInternacional' => 'N', 'desabilitarCompraEmergenciaInternacional' => 'N', 'desabilitarMontagemEmergencia' => 'N'));
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);
$ok = static fn (array $resposta): bool => ($resposta['ok'] ?? false) === true;
$rotas = static fn (array $lista): array => array_column($lista['abas'] ?? array(), 'rota', 'rotulo');
$emOrdem = static function (string $texto, array $trechos): bool {
    $onde = array_map(static fn (string $trecho): int|false => strpos($texto, $trecho), $trechos);
    $certa = $onde;
    sort($certa);
    return !in_array(false, $onde, true) && $onde === $certa;
};
$linha = static fn (array $mais = array()): array => $mais + array('Chave' => '70', 'D009_Id' => '900', 'D001_Id' => '100', 'D001_Codigo_Produto' => 'P10', 'D049_Flag_Tipo' => 'CP', 'Quantidade' => '12.00', 'Custo' => '3.50000');
$fornecedor = static fn (string $produto, string $id, string $nome): array => array('T241_D001_Id' => $produto, 'D024_Id' => $id, 'D024_Nome_Empresa' => $nome);
$base = static function (array $antes = array()) use ($linha, $fornecedor): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')));
    foreach ($antes + array(
        "'fx_comprar_itens'" => array($linha()),
        "'fx_comprar_fornecedores'" => array($fornecedor('100', '55', 'ACME')),
        "'fx_comprar_componentes'" => array(),
        "'fx_comprar_cotados'" => array(),
        "'fx_cotando'" => array(array('Fora' => '0')),
        "'fx_comprar_codigo'" => array(array('D083_Codigo_Produto_Fornecedor' => 'X-99')),
        "'fx_quotation_fornecedor'" => array(array('T293_D024_Id' => '55')),
        "'fx_embalagem'" => array(array('D049_Quantidade_Embalagem_Compra' => '6.00', 'D049_Quantidade_Minima_Compra' => '12.00')),
        "'fx_di_produto'" => array(array('D001_Id' => '100', 'D001_Codigo_Produto' => 'P10', 'D001_Descricao_Produto' => 'PARAFUSO', 'D001_Descricao_Ingles' => 'BOLT', 'D001_Peso_Unitario_Kg' => '0.01234', 'D001_D037_Id' => '1',
            'D005_Id' => '20', 'D149_Imposto_Importacao' => '16', 'D149_Importacao_IPI' => '6.5', 'D149_Importacao_PIS' => '2.1', 'D149_Importacao_COFINS' => '9.65')),
        "'fx_di_icms'" => array(array('D053_Aliquota_ICMS_Importacao' => null)),
        "SELECT T293_Id FROM T293 WHERE T293_Id = '41'" => array(),
        "'fx_quotation_situacao'" => array(),
    ) as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco;
};
$pede = static fn (string $tela, string $caminho = '', array $post = array(), ?BancoFalso $banco = null, array $permissoes = array(258, 259, 260), string $query = '', array $hardness = array()): array
    => pedirJson('imp', $tela, $caminho, $query, $post, $post !== array(), $permissoes, $banco ?? $base(), array_replace_recursive($ligadas, $hardness));

// O menu Importação abre a tela nova, com as etapas em abas (imp003/tab.php:14-31).
$menu = array_column(require dirname(__DIR__) . '/menu/entradas.php', null, 'codigo');
exigir(($menu['IMP']['tela'] ?? '') === 'imp/di' && $menu['IMP']['c029'] === 49 && $menu['IMP']['sinonimos'] === array('IMP003') && !isset($menu['IMP']['legado']), 'o menu Importação: ' . json_encode($menu['IMP']));
$etapas = static fn (array $permissoes, array $hardness = array()): array => $rotas(pedirJson('imp', 'di', '', '', permissoes: $permissoes, banco: $base(), hardness: $hardness ?: $ligadas)[1]);
exigir($etapas(array(49, 258, 259, 260, 261)) === array('Compras internacionais' => '/fx/imp/compras/', 'Quotation' => '/fx/imp/quotation/', 'Purchase Order' => '/fx/imp/po/'), 'as etapas: ' . json_encode($etapas(array(49, 258, 259, 260, 261))));
exigir($etapas(array(49)) === array(), 'só com a 49, só a D.I.: ' . json_encode($etapas(array(49))));
exigir($etapas(array(49, 259)) === array('Compras internacionais' => '/fx/imp/emergencia/'), 'só a emergência: ' . json_encode($etapas(array(49, 259))));
exigir($etapas(array(49, 259), array('C031' => array('desabilitarCompraEmergenciaInternacional' => 'N'))) === array('Compras internacionais' => '/fx/imp/comprasemergencia/'), 'sem a cotação de emergência, abre as compras');
exigir($etapas(array(49, 259), array('C031' => array('x' => 'N'))) === array(), 'com as de emergência desligadas, a aba some');

// Cada aba pede a permissão dela, e a rota recusa.
foreach (array('compras' => 258, 'cotacaoemergencia' => 259, 'comprasemergencia' => 259, 'emergencia' => 259, 'cotando' => 259, 'montagensemergencia' => 259) as $tela => $permissao) {
    [$status, $lista] = $pede($tela, permissoes: array($permissao));
    exigir($status === 200 && ($lista['semIncluir'] ?? false) === true, 'com a C029 ' . $permissao . ' abre ' . $tela . ', sem o Incluir: ' . $status);
    foreach (array(array(''), array('comando/automaticas', array('chaves' => array('70'), 'confirmado' => 'S'))) as $pedido) {
        [$status, , $banco] = $pede($tela, $pedido[0], $pedido[1] ?? array(), permissoes: array_values(array_diff(array(49, 94, 95, 258, 259, 260, 261), array($permissao))));
        exigir($status === 403 && $banco->passos === array(), 'sem a C029 ' . $permissao . ' recusa ' . $tela . ' ' . $pedido[0] . ': ' . $status);
    }
}

// Estoque: os importados ativos da empresa, com a descrição em inglês, a origem e a quantidade editável.
[, $lista, $banco] = $pede('compras', query: 'pagina=1&D001_Codigo_Produto=P10');
$sql = $banco->ultima('LIMIT');
$rotulos = array_column($lista['colunas'] ?? array(), 'rotulo');
exigir(array_diff(array('Código', 'Descrição', 'Descrição inglês', 'Orig.', 'Sugestão', 'Emergência', 'Qtde comprar', 'Embalagem', 'Compra mínima', 'Qtde orçada', 'Estq. físico', 'Qtde OC'), $rotulos) === array(), 'as colunas do estoque: ' . json_encode($rotulos, JSON_UNESCAPED_UNICODE));
exigir(isset(array_column($lista['colunas'], null, 'rotulo')['Qtde comprar']['editavel']), 'a quantidade a comprar se edita na lista');
exigir(str_contains($sql, 'D049_Origem_Mercadoria IN (1, 2, 6, 7)') && str_contains($sql, 'D009_C004_Id = 3') && str_contains($sql, "D001_Flag_Ativo = 'S'") && !str_contains($sql, 'D009A_Flag_Pertence_Empresa'), 'o recorte (est019/grid.php:32-35): ' . $sql);
exigir(($pede('compras', query: 'pagina=1')[1]['pedeFiltro'] ?? false) === true, 'a lista pede filtro');
[, , $banco] = $pede('compras', query: 'pagina=1&D001_Codigo_Produto=P10', hardness: array('C031' => array('listarItensNacionais' => 'S')));
exigir(!str_contains($banco->ultima('LIMIT'), 'D049_Origem_Mercadoria IN'), 'listarItensNacionais tira o recorte: ' . $banco->ultima('LIMIT'));
exigir(array_column($lista['abas'], 'rotulo') === array('Compras Estoque', 'Cotação Emergência', 'Compras Emergência', 'Montagens Emergência'), 'separada em estoque e emergência: ' . json_encode($lista['abas']));

// A quantidade respeita a mínima e a embalagem (est019/grid_func-ajax.php:1325-1362); zero limpa.
foreach (array('18' => null, '0' => null, '6' => Regras::MINIMA, '13' => Regras::EMBALAGEM, '12,5' => Regras::EMBALAGEM, '-6' => Regras::NEGATIVA) as $valor => $recusa) {
    [, $resposta, $banco] = $pede('compras', 'celula', array('chave' => '70', 'campo' => 'D009_Quantidade_Comprar', 'valor' => (string) $valor));
    exigir($ok($resposta) === ($recusa === null) && ($resposta['erro'] ?? null) === $recusa && str_contains($passos($banco), 'UPDATE D009') === ($recusa === null), 'a célula ' . $valor . ': ' . json_encode($resposta, JSON_UNESCAPED_UNICODE) . $passos($banco));
}
[, $resposta, $banco] = $pede('compras', 'celula', array('chave' => '99', 'campo' => 'D009_Quantidade_Comprar', 'valor' => '12'), $base(array("D009_Id = '99'" => array())));
exigir(!$ok($resposta) && $banco->passos === array(), 'o produto de outra empresa não se edita: ' . json_encode($resposta));

// Atualizar o cálculo do estoque é o recálculo da compra nacional: no estoque, pelo produto; na emergência, pelo do item.
[, $resposta] = $pede('compras', 'comando/calcular', array('chaves' => array('70')), $base(array('fx_calcular_produtos' => array())));
exigir(str_contains($resposta['geral'] ?? '', 'Não foi encontrado produtos'), 'chama o recálculo: ' . json_encode($resposta));
foreach (array('comprasemergencia' => 'T006_Id', 'montagensemergencia' => 'T006_Id', 'cotando' => 'T294_Id') as $tela => $chave) {
    [, , $banco] = $pede($tela, 'comando/calcular', array('chaves' => array('600', '601')), $base(array("'fx_comprar_produtos'" => array(array('Produto' => '900')), 'fx_calcular_produtos' => array())));
    exigir(str_contains($banco->ultima("'fx_comprar_produtos'"), $chave . " IN ('600', '601')") && str_contains($banco->ultima('fx_calcular_produtos'), 'D009_Id IN (900)'), 'recalcula os produtos dos itens de ' . $tela . ': ' . $banco->ultima("'fx_comprar_produtos'"));
}

// Emergência: o orçamento e o pedido saem da lista quando entram numa Quotation, também os que foram juntados.
[, $lista, $banco] = $pede('cotacaoemergencia');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T004_Id NOT IN (') && str_contains($sql, 'fx_quotation_junta') && !str_contains($sql, 'T219') && str_contains($sql, "T003_Flag_Status_Orcamento = 'P'") && str_contains($sql, 'D049_Origem_Mercadoria IN (1, 2, 6, 7)'), 'a cotação de emergência: ' . $sql);
[, $lista, $banco] = $pede('comprasemergencia');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T006_Id NOT IN (') && str_contains($sql, 'fx_quotation_junta') && !str_contains($sql, 'T219') && !str_contains($sql, 'T218') && str_contains($sql, "T006_Flag_Nao_Comprar != 'S'") && str_contains($sql, 'D049_Origem_Mercadoria IN (1, 2, 6, 7)'), 'as compras de emergência: ' . $sql);
exigir(($rotas($lista)['Cotando'] ?? '') === '/fx/imp/cotando/', 'as abas Cotar e Cotando: ' . json_encode($lista['abas']));
[, $lista] = $pede('emergencia', permissoes: array(259));
exigir(array_column($lista['abas'], 'rotulo') === array('Cotação Emergência', 'Compras Emergência', 'Montagens Emergência'), 'a emergência de quem não tem o estoque: ' . json_encode($lista['abas']));

// Gerar por fornecedor: pergunta, e grava uma Quotation para cada, no mesmo grupo.
$dois = array("'fx_comprar_itens'" => array($linha(), $linha(array('Chave' => '71', 'D009_Id' => '901', 'D001_Id' => '101', 'D001_Codigo_Produto' => 'P20', 'Quantidade' => '5.00'))),
    "'fx_comprar_fornecedores'" => array($fornecedor('100', '55', 'ACME'), $fornecedor('100', '56', 'BOLTS'), $fornecedor('101', '56', 'BOLTS')));
$gerar = static fn (string $tela, array $chaves, array $antes = array(), array $mais = array('confirmado' => 'S'), string $comando = 'automaticas', array $permissoes = array(258, 259, 260), ?BancoFalso $banco = null): array
    => $pede($tela, 'comando/' . $comando, array('chaves' => $chaves) + $mais, $banco ?? $base($antes), $permissoes);
[, $resposta, $banco] = $gerar('compras', array('70', '71'), $dois, array('x' => ''));
exigir(($resposta['confirmar'] ?? '') === 'Gerar 2 Quotations: ACME (1 item), BOLTS (2 itens)?' && $banco->passos === array(), 'a pergunta: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
exigir(str_contains($banco->ultima("'fx_comprar_itens'"), "D009_Id IN ('70', '71')") && str_contains($banco->ultima("'fx_comprar_itens'"), 'IF(D009_Quantidade_Comprar > 0, D009_Quantidade_Comprar, D009_Quantidade_Comprar_Calculada)'), 'só as marcadas, com a quantidade ou a sugestão: ' . $banco->ultima("'fx_comprar_itens'"));
[, $resposta, $banco] = $gerar('compras', array('70', '71'), $dois);
$texto = $passos($banco);
exigir($ok($resposta) && substr_count($texto, 'INSERT INTO T293 ') === 2 && substr_count($texto, 'INSERT INTO T294 ') === 3 && !isset($resposta['abrir']), 'uma por fornecedor: ' . json_encode($resposta) . $texto);
exigir(str_contains($texto, 'T293_Grupo = T293_Id') && str_contains($texto, "UPDATE T293 SET T293_Grupo = '1'") && str_contains($texto, 'C004_Observao_Cotation'), 'no mesmo grupo, com a observação padrão: ' . $texto);
exigir($emOrdem($texto, array('INSERT INTO T293 ', 'INSERT INTO T294 ', 'UPDATE T294 SET T294_Valor_Total_Custo', 'UPDATE T294 SET T294_Quantidade_Saldo', 'UPDATE T293 SET T293_Valor_VMLE', 'D009_Quantidade_Comprar = 0', 'COMMIT', 'INSERT INTO T162')), 'a ordem: ' . $texto);
exigir(preg_match("/INSERT INTO T294 .*'P10'.*'BOLT'.*'12'.*'3\.50000'/", $texto) === 1 && str_contains($texto, "'X-99'"), 'o item, com a descrição em inglês, o preço base e o código do fornecedor: ' . $texto);
exigir(str_contains($banco->ultima('FOR UPDATE'), 'FROM D009'), 'trava os produtos: ' . $banco->ultima('FOR UPDATE'));

// Com uma só, abre a ficha para quem pode.
[, $resposta] = $gerar('compras', array('70'));
exigir($ok($resposta) && ($resposta['abrir']['rota'] ?? '') === '/fx/imp/quotation/', 'abre a Quotation: ' . json_encode($resposta));
[, $resposta] = $gerar('compras', array('70'), permissoes: array(258));
exigir($ok($resposta) && !isset($resposta['abrir']), 'sem a 260 gera e não abre: ' . json_encode($resposta));

// Numa Quotation que já existe: só da empresa, sem criar outra.
[, $resposta, $banco] = $gerar('compras', array('70'), mais: array('quotation' => '40', 'confirmado' => 'S'), comando: 'manual');
$texto = $passos($banco);
exigir($ok($resposta) && !str_contains($texto, 'INSERT INTO T293 ') && !str_contains($texto, 'T293_Grupo') && preg_match("/INSERT INTO T294 .*VALUES \('40'/", $texto) === 1 && $banco->ultima("'fx_comprar_fornecedores'") === '', 'põe na Quotation 40: ' . json_encode($resposta) . $texto);
foreach (array('41', '', 'x') as $quotation) {
    [, $resposta, $banco] = $gerar('compras', array('70'), mais: array('quotation' => $quotation, 'confirmado' => 'S'), comando: 'manual');
    exigir(($resposta['erros']['quotation'] ?? '') === Compra::SEM_QUOTATION && $banco->passos === array(), 'recusa a Quotation ' . $quotation . ': ' . json_encode($resposta));
}
[, $resposta, $banco] = $gerar('compras', array('70'), array("'fx_quotation_fornecedor'" => array()), array('quotation' => '40', 'confirmado' => 'S'), 'manual');
exigir(!$ok($resposta) && str_contains($banco->ultima("'fx_quotation_fornecedor'"), 'FOR UPDATE') && !str_contains($passos($banco), 'INSERT'), 'trava a Quotation, e recusa a que sumiu: ' . json_encode($resposta));

// A sugestão se cota uma vez: o produto que já está em Quotation com saldo só entra de novo com a quantidade digitada.
$cotados = array("'fx_comprar_cotados'" => array(array('T294_D009_Id' => '900', 'Quotations' => '31')));
[, $resposta, $banco] = $gerar('compras', array('70'), $cotados);
exigir(str_contains($resposta['geral'] ?? '', 'P10 (Quotation 31)') && !str_contains($passos($banco), 'INSERT'), 'não repete a sugestão já cotada: ' . json_encode($resposta));
[, $resposta] = $gerar('compras', array('70'), $cotados + array("'fx_comprar_itens'" => array($linha(array('Digitada' => '12.00')))));
exigir($ok($resposta), 'com a quantidade digitada, cota de novo: ' . json_encode($resposta));

// Juntar os iguais: um item só, com a soma, e os dois pedidos guardados.
$iguais = array("'fx_comprar_itens'" => array($linha(array('Chave' => '600', 'Quantidade' => '4.00', 'Custo' => '0')), $linha(array('Chave' => '601', 'Quantidade' => '2.50', 'Custo' => '0'))));
[, $lista] = $pede('comprasemergencia');
$campos = array_column(array_column($lista['comandos'] ?? array(), null, 'nome')['automaticas']['campos'] ?? array(), null, 'id');
exigir(($campos['juntar']['valor'] ?? '') === 'S', 'juntar é o padrão: ' . json_encode($lista['comandos'] ?? null));
[, $resposta, $banco] = $gerar('comprasemergencia', array('600', '601'), $iguais, array('juntar' => 'S', 'confirmado' => 'S'));
$texto = $passos($banco);
exigir($ok($resposta) && substr_count($texto, 'INSERT INTO T294 ') === 1 && preg_match("/INSERT INTO T294 \([^)]*T294_T006_Id[^)]*\).*'6\.5'/", $texto) === 1 && str_contains($texto, "'600'"), 'soma a quantidade: ' . json_encode($resposta) . $texto);
exigir(substr_count($texto, 'INSERT INTO fx_quotation_junta ') === 1 && str_contains($texto, "VALUES ('1', 'T006', '601')") && !str_contains($texto, 'UPDATE D009'), 'guarda o segundo pedido: ' . $texto);
[, , $banco] = $gerar('comprasemergencia', array('600', '601'), $iguais, array('juntar' => 'N', 'confirmado' => 'S'));
exigir(substr_count($passos($banco), 'INSERT INTO T294 ') === 2 && !str_contains($passos($banco), 'fx_quotation_junta'), 'sem juntar, um item por pedido: ' . $passos($banco));
[, , $banco] = $gerar('cotacaoemergencia', array('600', '601'), $iguais, array('juntar' => 'S', 'confirmado' => 'S'));
exigir(str_contains($passos($banco), 'T294_T004_Id') && str_contains($passos($banco), "VALUES ('1', 'T004', '601')"), 'do orçamento, guarda o item do orçamento: ' . $passos($banco));

// Dois orçamentos de 10 com 5 livres no estoque: faltam 15, e não 5 de cada um.
$orcados = array("'fx_comprar_itens'" => array($linha(array('Chave' => '600', 'Quantidade' => '10.00', 'Livre' => '5.00')), $linha(array('Chave' => '601', 'Quantidade' => '10.00', 'Livre' => '5.00'))));
[, , $banco] = $gerar('cotacaoemergencia', array('600', '601'), $orcados, array('juntar' => 'S', 'confirmado' => 'S'));
exigir(preg_match("/INSERT INTO T294 .*'15'/", $passos($banco)) === 1, 'desconta o estoque uma vez: ' . $passos($banco));
[, , $banco] = $gerar('cotacaoemergencia', array('600'), array("'fx_comprar_itens'" => array($linha(array('Chave' => '600', 'Quantidade' => '4.00', 'Livre' => '5.00')))));
exigir(preg_match("/INSERT INTO T294 .*'4'/", $passos($banco)) === 1, 'com estoque para tudo, cota o pedido inteiro, como a lista: ' . $passos($banco));

// O produzido entra pelos componentes comprados, na quantidade da engenharia (EST019.php:481-640).
$produzido = array("'fx_comprar_itens'" => array($linha(array('Chave' => '600', 'D049_Flag_Tipo' => 'PD', 'Quantidade' => '3.00'))));
[, $resposta, $banco] = $gerar('comprasemergencia', array('600'), $produzido + array("'fx_comprar_componentes'" => array(array('D074_D001_Id' => '100', 'D009_Id' => '910', 'D074_Quantidade' => '2.000000'), array('D074_D001_Id' => '100', 'D009_Id' => '911', 'D074_Quantidade' => '0.500000'))));
$texto = $passos($banco);
exigir($ok($resposta) && substr_count($texto, 'INSERT INTO T294 ') === 2 && str_contains($texto, "'910'") && str_contains($texto, "'6'") && str_contains($texto, "'1.5'"), 'os componentes: ' . json_encode($resposta) . $texto);

foreach (array(
    Gerar::NENHUM => array('compras', array(), array()),
    Gerar::SAIU => array('comprasemergencia', array('600', '601'), array()),
    Escrita::SEM_ENGENHARIA => array('comprasemergencia', array('600'), $produzido),
    Escrita::SEM_FORNECEDOR => array('compras', array('70'), array("'fx_comprar_fornecedores'" => array())),
    'Sem quantidade a comprar: P10.' => array('compras', array('70'), array("'fx_comprar_itens'" => array($linha(array('Quantidade' => '-3.00'))))),
) as $motivo => [$tela, $chaves, $antes]) {
    [, $resposta, $banco] = $gerar($tela, $chaves, $antes);
    exigir(!$ok($resposta) && str_contains($resposta['geral'] ?? '', $motivo) && !str_contains($passos($banco), 'INSERT') && !str_contains($passos($banco), 'COMMIT'), 'recusa ' . $motivo . ': ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
}
foreach (array('INSERT INTO T293 ', 'INSERT INTO T294 ', 'INSERT INTO fx_quotation_junta ', 'UPDATE T293 SET T293_Valor_VMLE') as $trecho) {
    $falha = $base($iguais);
    $falha->recusar = array($trecho);
    [, $resposta, $banco] = $gerar('comprasemergencia', array('600', '601'), mais: array('juntar' => 'S', 'confirmado' => 'S'), banco: $falha);
    exigir(($resposta['geral'] ?? '') === Gerar::FALHA && str_contains($passos($banco), 'ROLLBACK') && !str_contains($passos($banco), 'COMMIT'), 'falha em ' . $trecho . ': ' . json_encode($resposta));
}

// Cotando: os itens de Quotation com saldo que nasceram de pedido, e a PO direto deles (história 7).
[, $lista, $banco] = $pede('cotando');
$sql = $banco->ultima('LIMIT');
exigir(isset(array_column($lista['colunas'], null, 'id')['T294_Quantidade_PO']['editavel']) && array_diff(array('Quotation', 'Fornecedor', 'Qtde Quotation', 'Saldo', 'Qtde nova PO', 'Pedidos'), array_column($lista['colunas'], 'rotulo')) === array(), 'as colunas do Cotando: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir(str_contains($sql, 'T294_Quantidade_Saldo > 0') && str_contains($sql, 'T293_C004_Id = 3') && str_contains($sql, 'fx_quotation_junta') && str_contains($sql, 'GROUP BY T294_Id'), 'o Cotando: ' . $sql);
$cotado = array("'fx_gerar_po'" => array(array('T294_Id' => '71', 'T294_Codigo_Produto' => 'P10', 'T294_Quantidade_Saldo' => '10.50000', 'T294_Quantidade_PO' => '4', 'Encerrado' => 'N', 'SemPedido' => '0', 'T293_Id' => '40', 'T293_Ordem_Compra' => '', 'T293_D024_Id' => '9', 'T293_D044_Id' => '2', 'Fornecedor' => 'ACME', 'Despesas' => '0')));
[, $resposta, $banco] = $pede('cotando', 'comando/gerar', array('chaves' => array('71'), 'confirmado' => 'S'), $base($cotado), array(259));
exigir($ok($resposta) && str_contains($passos($banco), 'INSERT INTO T295 ') && str_contains($passos($banco), 'INSERT INTO T296 '), 'gera a PO dos cotados: ' . json_encode($resposta) . $passos($banco));
exigir(str_contains($banco->ultima("'fx_gerar_po'"), "tabela = 'T004'"), 'o orçamento juntado sem pedido também segura a PO: ' . $banco->ultima("'fx_gerar_po'"));
[, $resposta, $banco] = $pede('cotando', 'celula', array('chave' => '71', 'campo' => 'T294_Quantidade_PO', 'valor' => '3'), $base(array("'fx_saldo_do_item'" => array(array('T294_Quantidade_Saldo' => '10.50000')))), array(259));
exigir($ok($resposta) && str_contains($passos($banco), 'UPDATE T294'), 'a quantidade da PO na célula: ' . json_encode($resposta));
// A 259 não alcança o item que não é de emergência: o do estoque e o avulso são da aba Quotation (260).
$avulso = array("'fx_cotando'" => array(array('Fora' => '1')));
foreach (array(array('comando/gerar', array('chaves' => array('71'), 'confirmado' => 'S')), array('comando/calcular', array('chaves' => array('71'))), array('celula', array('chave' => '71', 'campo' => 'T294_Quantidade_PO', 'valor' => '3'))) as [$caminho, $post]) {
    [, $resposta, $banco] = $pede('cotando', $caminho, $post, $base($avulso + $cotado), array(259));
    exigir(!$ok($resposta) && $banco->passos === array(), 'recusa em ' . $caminho . ' o item que não é de emergência: ' . json_encode($resposta));
}

// Duplicar a Quotation leva os pedidos juntados.
[, $resposta, $banco] = $pede('quotation', 'comando/duplicar', array('chave' => '40', 'fornecedor' => '56'));
exigir($ok($resposta) && str_contains($passos($banco), 'INSERT INTO fx_quotation_junta '), 'a cópia leva os juntados: ' . json_encode($resposta) . $passos($banco));

// A tabela dos juntados sobe com o banco, como as outras do framework (ADR 0074).
$raiz = dirname(__DIR__, 2);
exigir(str_contains((string) file_get_contents($raiz . '/infra/banco/quotation.sql'), 'CREATE TABLE IF NOT EXISTS fx_quotation_junta '), 'o DDL');
foreach (array('docker-compose.yml', 'infra/docker/db/Dockerfile', 'infra/docker/db/subir.sh', 'infra/banco/subir-com-rotinas.sh') as $subida) {
    exigir(str_contains((string) file_get_contents($raiz . '/' . $subida), 'quotation'), $subida . ' aplica a tabela');
}

echo "ok\n";
