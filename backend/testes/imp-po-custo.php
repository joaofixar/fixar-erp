<?php

// comex/14: as despesas (imp/podespesas), o pacote, o Calcular e o PDF da PO (imp/po). O esperado do cálculo saiu do
// Hardness (calculaCustoProduto, IMP005.php:2976, e T296_Gravar_Totalizacao), rodado na Base local em 29/12/2026.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Imp\Didespesas\Lancamento;
use Fx\Prog\Imp\Po\Calculo;
use Fx\Prog\Imp\Po\Impressao;
use Fx\Prog\Imp\Po\Regras;
use Fx\Prog\Imp\Po\Status;
use Fx\Prog\Imp\Podespesas\Regras as DaDespesa;

$marcas = array('Base_II', 'Base_IPI', 'Base_PIS', 'Base_COFINS', 'Base_ICMS', 'Custo', 'Preco_NFe');
$despesa = static fn (array $campos, string ...$somam): array => $campos + array('T300_T295_Id' => '50', 'T300_Flag_Tipo' => 'V', 'T300_Flag_ME' => 'N', 'T300_Cotacao_ME' => '0.0000', 'D191_Tipo_Despesa' => '1', 'D191_Tipo' => '1')
    + array_combine(array_map(static fn (string $m): string => 'T300_Flag_Soma_' . $m, $marcas), array_map(static fn (string $m): string => in_array($m, $somam, true) ? 'S' : 'N', $marcas));
$item = static fn (string $id, string $quantidade, string $custo, string $peso, string $ii, string $ipi): array => array('T296_Id' => $id, 'T296_T295_Id' => '50', 'T296_Quantidade' => $quantidade, 'T296_Valor_Custo_Unitario' => $custo,
    'T296_Peso_Kg_Liquido_Unitario' => $peso, 'T296_Aliquota_Imposto_Importacao' => $ii, 'T296_Aliquota_IPI' => $ipi, 'T296_Aliquota_PIS' => '2.10', 'T296_Aliquota_COFINS' => '9.65', 'T296_Aliquota_ICMS' => '18.00',
    'T296_Aliquota_ICMS_Presumido' => '0.00', 'T296_Percentual_Reducao_ICMS_Presumido' => '0.00', 'T296_Cotacao_CC' => '0.0000', 'T296_Flag_Calculo_Manual' => 'N', 'T296_Valor_Adicao' => null);
$frete = $despesa(array('T300_Id' => '5', 'D191_Descricao_Despesa' => 'FRETE', 'D191_Tipo_Despesa' => '6', 'T300_Flag_ME' => 'S', 'T300_Cotacao_ME' => '5.2500', 'T300_Valor' => '30.0000', 'T300_Flag_Tipo_Rateio' => 'P'), 'Base_II', 'Base_IPI', 'Base_PIS', 'Base_COFINS', 'Base_ICMS', 'Custo');
$caso = array(
    // As marcas em N: a PO soma os impostos no custo sempre (ADR 0073).
    "'fx_po_calculo'" => array(array('T295_Id' => '50', 'T295_Cotacao_ME' => '5.2000', 'T295_Cotacao_CC' => '0.0000', 'T295_Somar_PIS_Custo' => 'N', 'T295_Somar_COFINS_Custo' => 'N', 'T295_Somar_IPI_Custo' => 'N', 'T295_Somar_ICMS_Pagar_Custo' => 'N')),
    "'fx_po_calculo_itens'" => array($item('61', '10.00000', '2.5000000', '0.500000', '14.00', '6.50'), $item('63', '3.00000', '7.3333333', '1.250000', '16.00', '0.00')),
    "'fx_po_calculo_despesas'" => array($frete, $despesa(array('T300_Id' => '7', 'D191_Descricao_Despesa' => 'DESEMBARACO', 'T300_Valor' => '100.0000', 'T300_Flag_Tipo_Rateio' => 'C'), 'Custo')),
);

// A PO 50 e a despesa 5 são da empresa 3; a PO 51 e a despesa 6, de outra.
$aprovada = array('T295_Flag_Status' => '3', 'T295_Valor_Total' => '47.00', 'T295_Liberou_Alcada_Valor_Total' => '47.00', 'DIs' => '0');
$base = static function (array $antes = array()) use ($aprovada, $caso): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')));
    foreach ($antes + $caso as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("SELECT T295_Id FROM T295 WHERE T295_Id = '51'", array())
        ->quando("WHERE T300_Id = '6' AND T295_C004_Id", array())
        ->quando("'fx_po_situacao'", array($aprovada))
        ->quando("'fx_po_cabecalho'", array(array('T295_Ordem_Compra' => 'PO-1', 'T295_Nome_Status' => 'Aprovado', 'T295_Flag_Status' => '3', 'Itens' => '2', 'TotalNota' => '505.42', 'TotalCusto' => '740.65')))
        ->quando("'fx_po_impressao'", array($aprovada + array('T295_Id' => '50', 'T295_Ordem_Compra' => 'PO-1', 'T295_Data_Emissao' => '2026-12-01', 'T295_Data_Embarque' => '2026-12-10', 'T295_Shipping_Term' => 'FOB SHANGHAI', 'T295_Shipping_Condition' => 'BY SEA',
            'T295_Payment_Term' => '30 DAYS', 'T295_Transfer_Fe' => '15.5000', 'T295_Important_Remark' => "KEEP DRY <b>\nNO WOOD", 'T295_Ship_To' => 'SANTOS PORT', 'D024_Nome_Empresa' => 'ACME LTD', 'D030_Nome_Pais' => 'CHINA', 'D044_Simbolo' => 'US$', 'Comprador' => 'ANA')))
        ->quando("'fx_po_impressao_itens'", array(array('T296_Codigo_Produto' => 'P10', 'T296_Codigo_Produto_Fornecedor' => 'X-99', 'T296_Descricao_Produto' => 'BOLT', 'T296_Quantidade' => '1000.00000', 'T296_Valor_Custo_Unitario' => '2.5012300',
            'T296_Valor_Total_Custo' => '2501.23', 'T296_Peso_Kg_Liquido_Total' => '5.000000', 'D037_Unidade' => 'PC', 'D005_Classificacao_Fiscal' => '7318.15.00')))
        ->quando('FROM C004 LEFT JOIN', array(array('C004_Nome_Empresa' => 'FIXAR PARAFUSOS')))
        ->quando('INFORMATION_SCHEMA', array())
        ->quando('SHOW COLUMNS', array())
        ->quando('FROM D190 ORDER', array(array('D190_Id' => '4', 'D190_Tipo_Despesa' => 'MARITIMO')))
        ->quando('FROM D192 LEFT JOIN D191', array(array('D191_Descricao_Despesa' => 'FRETE', 'D192_Flag_Tipo' => 'V'), array('D191_Descricao_Despesa' => 'SISCOMEX', 'D192_Flag_Tipo' => 'F')))
        ->quando('SELECT * FROM T300 WHERE T300_T295_Id', array());
};
$po = static fn (string $caminho = '', string $query = '', array $post = array(), bool $envio = false, ?BancoFalso $banco = null, array $permissoes = array(261)): array
    => pedirJson('imp', 'po', $caminho, $query, $post, $envio, $permissoes, $banco ?? $base());
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);

// Lançar, alterar e excluir a despesa pela ficha.
[, $ficha] = $po('form', 'acaoId=50');
exigir(array_column($ficha['filhas'], 'rota') === array('/fx/imp/po/filha/produtos/50/', '/fx/imp/po/filha/despesas/50/'), 'a ficha tem Despesas: ' . json_encode($ficha['filhas'] ?? $ficha));
[$status, $lista, $banco] = $po('filha/despesas/50');
exigir($status === 200 && str_contains($banco->ultima('LIMIT'), "T300_T295_Id = '50'") && str_contains($banco->ultima('LIMIT'), 'T295_C004_Id = 3') && array_column($lista['comandos'], 'nome') === array('pacote'), 'as despesas da PO: ' . json_encode($lista['comandos'] ?? $lista));
$lancar = array('T300_D191_Id' => '8', 'T300_Data' => '28/12/2026', 'T300_Flag_ME' => 'S', 'T300_Cotacao_ME' => '5,1234', 'T300_Valor' => '1.250,5000', 'T300_Flag_Tipo' => 'V', 'T300_Flag_Tipo_Rateio' => 'P', 'T300_Flag_Soma_Base_II' => 'S', 'T300_T295_Id' => '51');
[, $resposta, $banco] = $po('filha/despesas/50/form', '', $lancar, true, $base(array('AS proxima' => array(array('proxima' => '4')))));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "'1250.5000'") && str_contains($texto, "'50'") && !str_contains($texto, "'51'") && str_contains($texto, 'T300_Ordem = 4 WHERE'), 'lança na PO da rota, no fim: ' . json_encode($resposta) . $texto);
[, $resposta] = $po('filha/despesas/50/form', '', array('T300_D191_Id' => '') + $lancar, true);
exigir(isset($resposta['erros']['T300_D191_Id']), 'a despesa é obrigatória: ' . json_encode($resposta));
[, $resposta, $banco] = $po('filha/despesas/50/form', '', array('T300_Flag_Tipo' => 'F') + $lancar, true);
exigir(($resposta['erros']['T300_Flag_Tipo'] ?? '') === DaDespesa::FORMULA && $banco->passos === array(), 'fórmula não se lança: ' . json_encode($resposta));
$ordem = array('AS po, T300_Ordem' => array(array('po' => '50', 'ordem' => '2')), 'ORDER BY T300_Ordem' => array(array('id' => '7'), array('id' => '8')));
[, $resposta, $banco] = $po('filha/despesas/50/form', 'acaoId=5', $lancar, true, $base($ordem));
exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), "T300_Ordem = 1 WHERE T300_Id = '7'") && str_contains($passos($banco), "T300_Ordem = 3 WHERE T300_Id = '8'"), 'as outras se arrumam em volta: ' . json_encode($resposta) . $passos($banco));
[, $resposta, $banco] = $po('filha/despesas/50/celula', '', array('chave' => '5', 'campo' => 'T300_Valor', 'valor' => '12,5000'), true, $base($ordem));
exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), "T300_Valor = '12.5000'"), 'edita na célula: ' . json_encode($resposta) . $passos($banco));
[, $resposta, $banco] = $po('filha/despesas/50/comando/excluir', '', array('chave' => '5', 'confirmado' => 'S'), true, $base(array('SELECT * FROM T300 WHERE T300_Id' => array(array('T300_Id' => '5', 'T300_T295_Id' => '50'))) + $ordem));
exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), 'DELETE FROM T300 ') && str_contains($passos($banco), "T300_Ordem = 2 WHERE T300_Id = '8'"), 'exclui e fecha a ordem: ' . json_encode($resposta) . $passos($banco));

// O pacote troca o anterior e deixa as despesas lançadas à mão (IMP005.php:2783).
$pacote = static fn (array $dados, ?BancoFalso $banco = null): array => $po('filha/despesas/50/comando/pacote', '', $dados, true, $banco);
[, $resposta, $banco] = $pacote(array('pacote' => '4'));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($resposta['mensagem'], 'incluídas: 2') && str_contains($resposta['mensagem'], 'SISCOMEX') && substr_count($texto, 'DELETE') === 1 && str_contains($texto, 'T300_D190_Id > 0') && str_contains($texto, "T295_D190_Id = '4' WHERE T295_Id = '50'"), 'o pacote entra: ' . json_encode($resposta) . $texto);
exigir(preg_match('/INSERT INTO T300 \((.*?)\) SELECT (.*) FROM D192 WHERE/', $texto, $sql) === 1, 'as colunas do pacote: ' . $texto);
foreach (array('T300_D191_Id' => 'D192_D191_Id', 'T300_Valor' => 'D192_Valor', 'T300_Flag_ME' => 'D192_Flag_ME', 'T300_Flag_Soma_Custo' => 'D192_Flag_Soma_Custo', 'T300_Flag_Tipo_Rateio' => 'D192_Flag_Tipo_Rateio') as $para => $de) {
    exigir(array_search($para, array_reverse(explode(', ', $sql[1])), true) === array_search($de, array_reverse(explode(', ', $sql[2])), true), $de . ' vai para ' . $para);
}
$doPacote = array('SELECT * FROM T300 WHERE T300_T295_Id' => array(array('T300_Id' => '5', 'T300_T295_Id' => '50', 'T300_D190_Id' => '3')));
[, $resposta, $banco] = $pacote(array('pacote' => '4'), $base($doPacote));
exigir(str_contains($resposta['confirmar'] ?? '', '(1)') && $banco->passos === array() && str_contains($banco->ultima('SELECT * FROM T300 WHERE T300_T295_Id'), 'T300_D190_Id > 0'), 'pergunta antes de tirar as do pacote: ' . json_encode($resposta));
foreach (array('4' => true, '0' => false) as $escolha => $entra) {
    [, $resposta, $banco] = $pacote(array('pacote' => (string) $escolha, 'confirmado' => 'S'), $base($doPacote));
    $texto = $passos($banco);
    exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "DELETE FROM T300 WHERE T300_T295_Id = '50' AND T300_D190_Id > 0") && strpos($texto, 'UPDATE T295 ') < strpos($texto, 'DELETE FROM T300 ') && str_contains($texto, 'SET T300_Ordem = fx_ordem') && str_contains($texto, 'INSERT INTO T162') && str_contains($texto, 'INSERT INTO T300 ') === $entra, 'troca ou retira o pacote ' . $escolha . ': ' . json_encode($resposta) . $texto);
}
exigir(str_contains($texto, "T295_D190_Id = NULL WHERE T295_Id = '50'"), 'sem pacote: ' . $texto);
foreach (array(array(array('FROM D192 LEFT JOIN D191' => array()), '4', Lancamento::PACOTE_VAZIO), array(array(), '', Lancamento::SEM_PACOTE)) as [$antes, $escolha, $motivo]) {
    [, $resposta, $banco] = $pacote(array('pacote' => $escolha), $base($antes));
    exigir(($resposta['erros']['pacote'] ?? '') === $motivo && $banco->passos === array(), $motivo . ' ' . json_encode($resposta));
}

// Calcular grava, item a item, o que o Hardness gravaria. Duas diferenças do ADR 0073: o preço da nota conta o custo do
// produto uma vez (130,00 e 114,40 a menos) e o total de despesas só leva as do tipo Outras.
$esperado = array(
    '61' => array('Base_Imposto_Importacao' => 220.0, 'Imposto_Importacao' => 30.8, 'Base_IPI' => 250.8, 'IPI' => 16.302, 'Base_PIS' => 220.0, 'PIS' => 4.62, 'Base_COFINS' => 220.0, 'COFINS' => 21.23, 'Base_ICMS_Sem_Reducao' => 292.952,
        'Base_ICMS_Normal' => 357.26, 'ICMS' => 64.3068, 'ICMS_Pagar' => 64.3068, 'Total_Custo_Final' => 410.45, 'Custo_Final_Unitario' => 41.045, 'Total_Preco_Nota_Fiscal' => 406.65 - 130.0),
    '63' => array('Base_Imposto_Importacao' => 181.899999, 'Imposto_Importacao' => 29.104, 'Base_IPI' => 211.003999, 'IPI' => 0.0, 'Base_PIS' => 181.899999, 'PIS' => 3.8199, 'Base_COFINS' => 181.899999, 'COFINS' => 17.55335, 'Base_ICMS_Sem_Reducao' => 232.377249,
        'Base_ICMS_Normal' => 283.39, 'ICMS' => 51.0102, 'ICMS_Pagar' => 51.0102, 'Total_Custo_Final' => 330.2, 'Custo_Final_Unitario' => 110.066667, 'Total_Preco_Nota_Fiscal' => 346.777248 - 114.4),
);
$conferir = static function (BancoFalso $banco) use ($esperado, $passos): void {
    $gravados = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE T296 ')));
    exigir(count($gravados) === 2, 'um UPDATE por item: ' . $passos($banco));
    foreach (array_keys($esperado) as $i => $id) {
        exigir(str_ends_with($gravados[$i], "WHERE T296_Id = '" . $id . "' AND T296_T295_Id = '50'"), 'o item da PO: ' . $gravados[$i]);
        foreach ($esperado[$id] as $coluna => $valor) {
            exigir(preg_match('/\bT296_Valor_' . $coluna . " = '([^']*)'/", $gravados[$i], $achado) === 1 && abs((float) $achado[1] - $valor) < 0.0002, $id . ', ' . $coluna . ': ' . $valor . ' no Hardness, ' . ($achado[1] ?? 'nada') . ' aqui');
        }
        exigir(!str_contains($gravados[$i], 'T055_') && !str_contains($gravados[$i], 'Siscomex'), 'só colunas da T296: ' . $gravados[$i]);
    }
};
[, $resposta, $banco] = $po('comando/calcular', '', array('chave' => '50'), true);
exigir(($resposta['ok'] ?? false) === true && str_contains($resposta['mensagem'], '740,65') && str_contains($passos($banco), '@disable_trigger = NULL') && in_array('COMMIT', $banco->passos, true), 'calcula: ' . json_encode($resposta));
$conferir($banco);
exigir(str_contains($banco->ultima("'fx_po_calculo_itens'"), 'FOR UPDATE') && str_contains($banco->ultima("'fx_po_calculo_itens'"), 'T295_C004_Id = '), 'trava os itens da PO: ' . $banco->ultima("'fx_po_calculo_itens'"));
// A despesa marcada só para o preço da nota não entra na conta, como na D.I.
$comTaxa = array("'fx_po_calculo_despesas'" => array(...$caso["'fx_po_calculo_despesas'"], $despesa(array('T300_Id' => '9', 'D191_Descricao_Despesa' => 'TAXA', 'T300_Valor' => '50.0000', 'T300_Flag_Tipo_Rateio' => 'C'), 'Preco_NFe')));
[, , $banco] = $po('comando/calcular', '', array('chave' => '50'), true, $base($comTaxa));
$conferir($banco);

// O AFRMM entra na base do ICMS uma vez, e só se marcado (IMP005.php:3035): 292,952 e 292,952 + 100 x 130 / 244,4.
foreach (array('Custo' => 292.952, 'Base_ICMS' => 346.143489) as $marca => $valor) {
    $afrmm = $despesa(array('T300_Id' => '9', 'D191_Descricao_Despesa' => 'AFRMM', 'D191_Tipo_Despesa' => '5', 'D191_Tipo' => '', 'T300_Valor' => '100.0000', 'T300_Flag_Tipo_Rateio' => 'C'), $marca);
    [, , $banco] = $po('comando/calcular', '', array('chave' => '50'), true, $base(array("'fx_po_calculo_despesas'" => array(...$caso["'fx_po_calculo_despesas'"], $afrmm))));
    exigir(preg_match("/T296_Valor_Base_ICMS_Sem_Reducao = '([^']*)'/", $passos($banco), $achado) === 1 && abs((float) $achado[1] - $valor) < 0.0002, 'AFRMM com a marca ' . $marca . ': ' . ($achado[1] ?? 'nada'));
}

// O que não dá para calcular é recusado sem gravar, falando da PO; a falha no meio desfaz.
foreach (array(
    array("'fx_po_calculo'" => array(array('T295_Cotacao_ME' => '0.0000') + $caso["'fx_po_calculo'"][0])),
    array("'fx_po_calculo_itens'" => array()),
    array("'fx_po_calculo_despesas'" => array(array('T300_Flag_Tipo' => 'F', 'D191_Descricao_Despesa' => 'SISCOMEX') + $frete)),
    array("'fx_po_calculo_despesas'" => array(array('T300_Cotacao_ME' => '0.0000') + $frete)),
) as $i => $antes) {
    [, $resposta, $banco] = $po('comando/calcular', '', array('chave' => '50'), true, $base($antes));
    $motivo = $resposta['geral'] ?? '';
    exigir(str_contains($motivo, array('cotação da PO', 'A PO não tem itens', 'SISCOMEX usa fórmula', 'cotação da despesa FRETE')[$i]) && !str_contains($motivo, 'D.I.') && !str_contains($passos($banco), 'UPDATE'), 'recusa ' . $i . ': ' . json_encode($resposta));
}
$falha = $base();
$falha->recusar = array('UPDATE T296');
[, $resposta, $banco] = $po('comando/calcular', '', array('chave' => '50'), true, $falha);
exigir(($resposta['geral'] ?? '') === Calculo::FALHA && str_contains($passos($banco), '@disable_trigger = NULL') && !in_array('COMMIT', $banco->passos, true), 'a falha não grava nada: ' . $passos($banco));

// A ficha e a lista avisam quando o gravado não é mais o resultado da conta.
[, , $banco] = $po('comando/calcular', '', array('chave' => '50'), true);
$gravados = $caso["'fx_po_calculo_itens'"];
foreach (array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE T296 '))) as $i => $sql) {
    preg_match_all("/(T296_\w+) = '([^']*)'/", strstr($sql, ' WHERE ', true), $colunas);
    $gravados[$i] += array_combine($colunas[1], $colunas[2]);
}
$avisa = static function (array $antes) use ($po, $base): array {
    [, $ficha] = $po('form', 'acaoId=50', banco: $base($antes));
    [, , $banco] = $po(banco: $base($antes));
    preg_match('/IF\(T295_Id IN \(([\d, ]*)\)/', $banco->ultima('LIMIT'), $ids);
    return array(in_array('Cálculo pendente', $ficha['cabecalho']['selos'], true), $ids[1] ?? 'sem a coluna');
};
$emDia = array("'fx_po_calculo_itens'" => $gravados);
exigir($avisa($emDia) === array(false, '0'), 'em dia: ' . json_encode($avisa($emDia)));
exigir($avisa(array()) === array(true, '50'), 'nunca calculada: ' . json_encode($avisa(array())));
foreach (array(
    'despesa nova' => $emDia + $comTaxa,
    'cotação' => $emDia + array("'fx_po_calculo'" => array(array('T295_Cotacao_ME' => '5.3000') + $caso["'fx_po_calculo'"][0])),
    'alíquota' => array("'fx_po_calculo_itens'" => array(array('T296_Aliquota_ICMS' => '7.00') + $gravados[0], $gravados[1])),
    'despesa excluída' => $emDia + array("'fx_po_calculo_despesas'" => array($frete)),
) as $mudou => $antes) {
    exigir($avisa($antes) === (array(true, '50')), $mudou . ': ' . json_encode($avisa($antes)));
}
exigir($avisa(array("'fx_po_calculo_itens'" => array())) === array(false, '0'), 'sem itens não há o que calcular');
// O filtro não depende de quais estão pendentes na hora: a chave é fixa.
foreach (array('pendente' => ' T295_Id IN (50)', 'em dia' => 'NOT T295_Id IN (50)') as $valor => $onde) {
    [, $lista, $banco] = $po('', 'pagina=1&' . http_build_query(array('Calculo' => $valor)));
    exigir(in_array('Calculo', array_column($lista['filtros'], 'id'), true) && str_contains(strstr($banco->ultima('LIMIT'), 'WHERE T295_C004_Id') ?: '', $onde), 'filtra o cálculo ' . $valor . ': ' . json_encode($lista['filtros']) . $banco->ultima('LIMIT'));
}
[, $lista, $banco] = $po(banco: $base(array("'fx_po_calculo'" => static fn (): bool => false)));
exigir(str_contains($banco->ultima('LIMIT'), "'Não conferido' as Calculo"), 'a leitura que falha não vira em dia');
[, $lista, $banco] = $po();
exigir(in_array('Cálculo', array_column($lista['colunas'], 'rotulo'), true) && str_contains($banco->ultima("'fx_po_calculo'"), 'NOT IN (5, 6)'), 'a lista mostra; a finalizada e a cancelada não avisam: ' . $banco->ultima("'fx_po_calculo'"));

// O PDF: termos, observações e destino, sem o custo nacionalizado. Só da PO aprovada.
$texto = static function (string $pdf): string {
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $partes);
    return str_replace("\0", '', implode('', array_map(static fn (string $parte): string => (string) @gzuncompress($parte), $partes[1])));
};
$comando = static fn (array $ficha): array => array_column($ficha['comandos'], null, 'nome')['pdf'] ?? array();
[, $ficha] = $po('form', 'acaoId=50');
exigir(($comando($ficha)['permitido']['permitido'] ?? null) === true, 'a aprovada imprime: ' . json_encode($comando($ficha)));
$folha = Impressao::po(new Fx\Framework\Contexto(banco: $base(), empresa: 3, usuario: 7), '50');
exigir(($folha['arquivo']['nome'] ?? '') === 'purchase-order-50-FIXAR-ACME.pdf' && str_starts_with($folha['arquivo']['conteudo'], '%PDF'), 'o pdf: ' . json_encode($folha['geral'] ?? $folha['arquivo']['nome'] ?? null));
$impresso = $texto($folha['arquivo']['conteudo']);
foreach (array('PO-1', 'FOB', 'SHANGHAI', 'BY SEA', '30 DAYS', 'KEEP DRY <b>', 'NO WOOD', 'SANTOS PORT', 'ACME LTD', 'CHINA', 'BOLT', 'X-99', '7318.15.00', '1,000', '2.50123', '2,501.23', '15.50', '01 Dec 2026', '10 Dec 2026') as $trecho) {
    exigir(preg_match('/' . str_replace(' ', '.*?', preg_quote($trecho, '/')) . '/s', $impresso) === 1, 'o pdf leva ' . $trecho);
}
exigir(!str_contains($impresso, 'R$'), 'o exportador não vê o custo');
foreach (array('0' => Status::SO_APROVADA, '1' => Status::SO_APROVADA, '2' => Status::SO_APROVADA, '6' => Status::SO_APROVADA, '4' => null, '5' => null) as $situacao => $motivo) {
    $linha = array('T295_Flag_Status' => (string) $situacao) + $aprovada;
    $antes = array("'fx_po_situacao'" => array($linha), "'fx_po_impressao'" => array($linha));
    [, $ficha] = $po('form', 'acaoId=50', banco: $base($antes));
    [, $resposta] = $po('comando/pdf', '', array('chave' => '50'), true, $base($antes));
    exigir(($comando($ficha)['permitido']['motivo'] ?? null) === $motivo && ($motivo === null || ($resposta['geral'] ?? '') === $motivo), 'status ' . $situacao . ': ' . json_encode(array($comando($ficha), $resposta['geral'] ?? null)));
}
$mudou = array("'fx_po_impressao'" => array(array('T295_Valor_Total' => '99.00') + $aprovada));
[, $resposta] = $po('comando/pdf', '', array('chave' => '50'), true, $base($mudou));
exigir(($resposta['geral'] ?? '') === Status::MUDOU_SEM_PDF, 'a que mudou de valor não imprime: ' . json_encode($resposta));
foreach (array("'fx_po_impressao'", "'fx_po_impressao_itens'", 'FROM C004 LEFT JOIN') as $trecho) {
    [, $resposta] = $po('comando/pdf', '', array('chave' => '50'), true, $base(array($trecho => static fn (): bool => false)));
    exigir(($resposta['geral'] ?? '') === Impressao::FALHA, 'consulta que falha não vira pdf: ' . $trecho . json_encode($resposta));
}

// Outra empresa e sem permissão: nada abre nem grava, pela ficha ou pela rota própria das despesas.
$envio = array('chave' => '51', 'pai' => '51', 'pacote' => '4', 'confirmado' => 'S', 'T300_T295_Id' => '51') + $lancar;
foreach (array(array('po', 'comando/calcular', ''), array('po', 'comando/pdf', ''), array('po', 'filha/despesas/51', ''), array('po', 'filha/despesas/51/comando/pacote', ''), array('po', 'filha/despesas/51/form', ''),
    array('podespesas', 'comando/pacote', ''), array('podespesas', 'form', ''), array('podespesas', 'form', 'acaoId=6')) as [$tela, $caminho, $query]) {
    [$status, $resposta, $banco] = pedirJson('imp', $tela, $caminho, $query, $envio, true, array(261), $base());
    exigir(($status !== 200 || ($resposta['ok'] ?? true) === false) && $banco->passos === array(), 'de outra empresa, ' . $tela . '/' . $caminho . ': ' . json_encode($resposta));
    [$status, , $banco] = pedirJson('imp', $tela, str_replace('51', '50', $caminho), $query, $envio, true, array(49), $base());
    exigir($status === 403 && $banco->passos === array(), 'sem a C029 261, ' . $tela . '/' . $caminho . ': ' . $status);
}
[, $resposta] = $po('comando/calcular', '', array('chave' => '51'), true);
exigir(($resposta['geral'] ?? '') === Regras::SEM_PO, 'a PO de outra empresa não calcula: ' . json_encode($resposta));
[, , $banco] = pedirJson('imp', 'podespesas', 'form', 'acaoId=5', array('T300_T295_Id' => '50') + $envio, true, array(261), $base($ordem));
exigir(str_contains($passos($banco), 'UPDATE T300 SET') && !str_contains($passos($banco), 'T300_T295_Id = '), 'a despesa não troca de PO: ' . $passos($banco));

echo "ok\n";
