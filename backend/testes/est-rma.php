<?php

// O RMA (est011) na tela nova: controle da empresa, ficha com atividades e documentos,
// e as duas origens da nota de devolução, que a Nota de Devolução de Vendas também abre. A remessa não entra.
// A gravação da nota se testa em dominio-devolucao-banco.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__) . '/publico/menu.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

$com = array(98);

[$status] = pedirJson('est', 'rma', '', 'pagina=1', permissoes: array(14));
exigir($status === 403, 'sem a C029 98 a rota recusa');

[$status, $lista, $b] = pedirJson('est', 'rma', '', 'pagina=1', permissoes: $com);
$rotulos = array_column($lista['colunas'] ?? array(), 'rotulo');
exigir($status === 200 && $rotulos === array(
    'Data Abertura', 'Data Conclusão', 'Cliente', 'Contato', 'Código', 'Descrição', 'Qte', 'Tipo', 'Fornecedor',
    'Contato fornecedor', 'Preço un', 'Preço total', 'Usuário', 'Hora', 'Observação', 'NF Venda', 'NF Rem.Cli',
    'NF Rem.Forn', 'NF Ret.Forn', 'NF Ret.Cli', 'Status', 'UF', 'Pedido NF', 'Pedido', 'Transportadora venda', 'Situação',
), 'o controle: ' . json_encode($rotulos));
$situacao = array_values(array_filter($lista['colunas'] ?? array(), static fn (array $coluna): bool => $coluna['rotulo'] === 'Situação'))[0] ?? array();
exigir(($situacao['tons']['concluído'] ?? '') === 'apagado' && ($situacao['tons']['pendente'] ?? '') === 'andamento', 'a concluida e a pendente se distinguem: ' . json_encode($situacao));
exigir(str_contains($b->ultima('D009_C004_Id'), 'D009_C004_Id = 3'), 'o controle e da empresa: ' . $b->ultima('D009_C004_Id'));
$filtros = array_column($lista['filtros'] ?? array(), 'rotulo');
foreach (array('Código', 'Descrição', 'Cliente', 'Fornecedor', 'Usuário', 'Status', 'Tipo', 'Data Abertura', 'Data Conclusão', 'Lote Fabricação', 'Ação', 'UF', 'NF Venda', 'Transp.Venda') as $filtro) {
    exigir(in_array($filtro, $filtros, true), 'filtro ' . $filtro);
}
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Controle', 'Gerar nota devolução (Origem emitidas)', 'Gerar nota de devolução (Origem recebidas)'), 'as abas, sem remessa: ' . json_encode(array_column($lista['abas'] ?? array(), 'rotulo')));

$produto = (new BancoFalso(array(array('existe' => '1'))))->quando('fx_rma_produto', array(array('D009_Id' => '15')));
[, $gravou, $b] = pedirJson('est', 'rma', 'form', '', array(
    'T182_D009_Id' => '15', 'T182_D024_Id_Cliente' => '8', 'T182_D024_Id_Fornecedor' => '', 'T182_D013_Id_Cliente' => '',
    'T182_D013_Id_Fornecedor' => '', 'T182_Quantidade' => '1', 'T182_C004_Id' => '3', 'T182_Tipo_Documento' => '',
    'T182_Numero_Documento' => '', 'T182_Id_Produto' => '0', 'T182_D197_Id' => '0',
), true, $com, $produto);
$passos = implode("\n", $b->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T182') && str_contains($passos, 'T182_C004_Id') && str_contains($passos, "T182_C007_Id = '7'"), 'inclui o chamado da empresa: ' . $passos);
[, $gravou] = pedirJson('est', 'rma', 'form', '', array('T182_D009_Id' => '99', 'T182_Quantidade' => '1'), true, $com, new BancoFalso());
exigir(($gravou['ok'] ?? true) === false, 'produto de outra empresa nao entra: ' . json_encode($gravou));
$chamado = new BancoFalso(array(array('T182_Id' => '4', 'T182_Quantidade' => '1')));
[, $apagou, $b] = pedirJson('est', 'rma', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: $com, banco: $chamado);
exigir(($apagou['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'DELETE FROM T182'), 'exclui o chamado: ' . json_encode($b->passos));
[, $apagou] = pedirJson('est', 'rma', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso(array(array('T182_Id' => '4'))))->quando('fx_rma', array()));
exigir(($apagou['geral'] ?? '') === 'Este registro não é desta tela.', 'chamado de outra empresa nao exclui: ' . json_encode($apagou));

[, $ficha] = pedirJson('est', 'rma', 'form', 'acaoId=4', permissoes: $com, banco: $chamado);
$filhas = array_column($ficha['filhas'] ?? array(), 'id');
exigir(in_array('atividades', $filhas, true) && in_array('documentos', $filhas, true), 'o chamado aberto mostra atividades e documentos: ' . json_encode($filhas));
[, $atividades, $b] = pedirJson('est', 'rma', 'filha/atividades/4', permissoes: $com, banco: $chamado);
exigir(str_contains($b->ultima('D085_T182_Id'), "D085_T182_Id = '4'") && array_column($atividades['colunas'] ?? array(), 'rotulo') === array('Data', 'Hora', 'Usuário', 'Mensagem'), 'as atividades do chamado: ' . $b->ultima('D085'));
[, $docs, $b] = pedirJson('est', 'rma', 'filha/documentos/4', permissoes: $com, banco: $chamado);
exigir(str_contains($b->ultima('T271_T182_Id'), "T271_T182_Id = '4'") && in_array('Arquivo', array_column($docs['colunas'] ?? array(), 'rotulo'), true), 'os documentos do chamado');

[, $emitidas, $b] = pedirJson('est', 'rmadevolucaoemitidas', '', 'pagina=1', permissoes: $com);
exigir(($emitidas['pedeFiltro'] ?? false) === true && $b->ultima('FROM T008') === '', 'emitidas pedem a nota e nao consultam');
[, $emitidas, $b] = pedirJson('est', 'rmadevolucaoemitidas', '', 'pagina=1&T007_Numero_Nota_Fiscal=100', permissoes: $com);
exigir(str_contains($b->ultima('T007_C004_Id'), 'T007_C004_Id = 3') && in_array('Qtd Devolução', array_column($emitidas['colunas'] ?? array(), 'rotulo'), true), 'emitidas da empresa');
$itens = (new BancoFalso(array(array(
    'T008_Id' => '6', 'Nota' => '5', 'T008_Quantidade' => '2', 'T008_Quantidade_Devolucao' => '1', 'D024_Id' => '8', 'D001_Codigo_Produto' => 'ABC',
))))->quando('fx_devolucao_saldo', array());
[, $gerou] = pedirJson('est', 'rmadevolucaoemitidas', 'comando/gerar', post: array('nota' => '100'), envio: true, permissoes: $com, banco: $itens);
exigir(str_contains((string) ($gerou['geral'] ?? ''), 'A configuração recalcula as alíquotas'), 'a quantidade preenchida passa da conferência para a geração: ' . json_encode($gerou));
$passou = (new BancoFalso(array(array('T008_Id' => '6', 'T008_Quantidade' => '2', 'T008_Quantidade_Devolucao' => '1', 'D024_Id' => '8', 'D001_Codigo_Produto' => 'ABC'))))
    ->quando('fx_devolucao_saldo', array(array('quantidadeJaGerada' => '2', 'notas' => '90')));
[, $gerou] = pedirJson('est', 'rmadevolucaoemitidas', 'comando/gerar', post: array('nota' => '100'), envio: true, permissoes: $com, banco: $passou);
exigir(str_contains((string) ($gerou['geral'] ?? ''), 'Já geradas as notas 90'), 'o que já foi devolvido conta no saldo: ' . json_encode($gerou));
[, $gerou] = pedirJson('est', 'rmadevolucaoemitidas', 'comando/gerar', post: array('nota' => '100'), envio: true, permissoes: $com, banco: new BancoFalso());
exigir(($gerou['geral'] ?? '') === 'Preencha a quantidade dos produtos que serão devolvidos.', 'sem quantidade nao gera: ' . json_encode($gerou));
$dois = (new BancoFalso(array(
    array('T008_Id' => '6', 'T008_Quantidade' => '2', 'T008_Quantidade_Devolucao' => '1', 'D024_Id' => '8', 'D001_Codigo_Produto' => 'ABC'),
    array('T008_Id' => '7', 'T008_Quantidade' => '2', 'T008_Quantidade_Devolucao' => '1', 'D024_Id' => '9', 'D001_Codigo_Produto' => 'XYZ'),
)))->quando('fx_devolucao_saldo', array());
[, $gerou] = pedirJson('est', 'rmadevolucaoemitidas', 'comando/gerar', post: array('nota' => '100'), envio: true, permissoes: $com, banco: $dois);
exigir(($gerou['geral'] ?? '') === 'Notas fiscais com clientes diferentes! As notas devem ser do mesmo cliente.', 'clientes diferentes: ' . json_encode($gerou));

[, $recebidas, $b] = pedirJson('est', 'rmadevolucaorecebidas', '', 'pagina=1', permissoes: $com);
exigir(($recebidas['pedeFiltro'] ?? false) === true && $b->ultima('FROM T014') === '', 'recebidas pedem a nota');
[, $recebidas, $b] = pedirJson('est', 'rmadevolucaorecebidas', '', 'pagina=1&T013_Numero_Nota_Fiscal=200', permissoes: $com);
exigir(str_contains($b->ultima('T013_C004_Id'), 'T013_C004_Id = 3') && in_array('Qtd Devolução', array_column($recebidas['colunas'] ?? array(), 'rotulo'), true), 'recebidas da empresa');
[$status] = pedirJson('est', 'rmadevolucaoemitidas', '', 'pagina=1', permissoes: array(14));
exigir($status === 403, 'sem a C029 98 a origem emitida recusa');
foreach (array('devolucaoemitidas', 'devolucaorecebidas') as $deVendas) {
    [$status] = pedirJson('ven', $deVendas, '', 'pagina=1', permissoes: $com);
    exigir($status === 403, 'a ' . $deVendas . ' de Vendas pede a C029 179, não a do RMA');
    [$status, $lista] = pedirJson('ven', $deVendas, '', 'pagina=1', permissoes: array(179),
        banco: (new BancoFalso())->quando('fx_devolucao_cfop', array(array('D006_Id' => '44', 'D006_Codigo_CFOP' => '1.202', 'D006_Descricao' => 'Devolução'))));
    $campos = array_column($lista['comandos'][0]['campos'] ?? array(), null, 'id');
    exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && ($campos['cfop']['opcoes'][1]['valor'] ?? '') === '44' && isset($campos['locacao']) === ($deVendas === 'devolucaorecebidas'),
        'a ' . $deVendas . ' de Vendas e os campos da geração: ' . json_encode($lista['comandos'] ?? null));
}

$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$acesso = array('permissoes' => array(98 => true), 'usuario' => 7);
$vistas = \hardness\fxEntradasDoPerfil($fonte, $acesso);
$nomes = array();
foreach ($vistas as $entrada) {
    $nomes[$entrada['grupo'] . '|' . $entrada['nome']] = $entrada;
}
$rma = $nomes['Estoque|RMA'];
exigir(($rma['tela'] ?? '') === 'est/rma' && ($rma['c029'] ?? null) === 98 && ($rma['codigo'] ?? '') === 'RMA' && !isset($rma['legado']), 'o menu abre a tela nova: ' . json_encode($rma));
$sem = \hardness\fxEntradasDoPerfil($fonte, array('permissoes' => array(14 => true), 'usuario' => 7));
$semNomes = array();
foreach ($sem as $entrada) {
    $semNomes[] = $entrada['grupo'] . '|' . $entrada['nome'];
}
exigir(!in_array('Estoque|RMA', $semNomes, true), 'sem a permissao o menu nao mostra o RMA');
$achar = static fn (): ?string => null;
foreach (array('RMA', 'EST011') as $codigo) {
    $foi = Ir::resolver($vistas, $codigo, $achar);
    exigir(($foi['dados']['tela'] ?? '') === 'est/rma', 'o Ir para ' . $codigo . ' abre o RMA: ' . json_encode($foi['dados'] ?? null));
}
$devolucao = null;
foreach ($fonte as $entrada) {
    if (($entrada['codigo'] ?? '') === 'DEV') {
        $devolucao = $entrada;
    }
}
exigir(($devolucao['tela'] ?? '') === 'ven/devolucaoemitidas' && ($devolucao['c029'] ?? null) === 179 && !isset($devolucao['legado']), 'Nota de Devolução de Vendas abre a tela nova');

echo "ok\n";
