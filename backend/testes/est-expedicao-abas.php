<?php

// As abas que a Expedição Mercadorias ainda guardava (est002/tab.php), na Expedição nova.
// A permissão continua a C029 20. O item antigo saiu do menu: o Ir para cai na Expedição nova.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

$com = array(20);
$etapas = array('Separação', 'Conferência', 'Emitir NF', 'Notas', 'Aguardando coleta');
$novas = array('Coletados', 'Divergências', 'Geral', 'Pedidos retornados', 'Correios');

[$status] = pedirJson('est', 'expedicao', '', 'pagina=1', permissoes: array(14));
exigir($status === 403, 'sem a C029 20 as abas novas recusam com a tela');

[$status, $lista] = pedirJson('est', 'expedicao', '', 'pagina=1', permissoes: $com);
$rotulos = array_column($lista['abas'] ?? array(), 'rotulo');
exigir($status === 200 && $rotulos === array_merge($etapas, $novas), 'as etapas de hoje e as cinco abas que faltavam: ' . json_encode($rotulos));

foreach (array('coletados', 'divergenciaspedido', 'geral', 'retornados', 'correios') as $tela) {
    [$status] = pedirJson('est', $tela, '', 'pagina=1', permissoes: array(14));
    exigir($status === 403, 'sem a C029 20 a tela ' . $tela . ' recusa');
}

$banco = new BancoFalso();
[, $coletados] = pedirJson('est', 'coletados', '', 'pagina=1', permissoes: $com, banco: $banco);
$titulos = array_column($coletados['colunas'] ?? array(), 'rotulo');
exigir($titulos === array('Pedido', 'Cliente', 'Emissão', 'Saída', 'Prazo entrega', 'Coletou', 'Coleta', 'Tipo', 'NF', 'Transportadora', 'CFOP', 'Box', 'Romaneio', 'XML'), 'coletados: ' . json_encode($titulos));
$sql = $banco->ultima('T005_Flag_Status');
exigir(str_contains($sql, 'T005_C004_Id = 3') && str_contains($sql, "T005_Flag_Status = '5'") && str_contains($banco->ultima('T178_Descricao'), "T178_Descricao = 'Coletado'"), 'coletados da empresa, status 5: ' . $sql);
exigir(array_column($coletados['comandos'] ?? array(), 'nome') === array('minuta', 'devolver'), 'coletados imprime a minuta e devolve');

$nota = new BancoFalso(array(array(
    'T007_Id' => '3', 'T007_Numero_Nota_Fiscal' => '100', 'T005_Id' => '9', 'T005_Flag_Status' => '5',
    'D024_Nome_Empresa' => 'ACME', 'D022_Nome_Empresa' => 'TRANSP',
)));
$nota->quando('fx_coletado_transporte', array());
if (class_exists(\TCPDF::class)) {
    $entregas = sys_get_temp_dir() . '/fx-minuta-' . getmypid();
    @mkdir($entregas);
    [, $minuta, $b] = pedirJson('est', 'coletados', 'comando/minuta', post: array('chaves' => array('3')), envio: true, permissoes: $com, banco: $nota, entregas: $entregas);
    exigir(($minuta['arquivo']['nome'] ?? '') === 'minuta-3.pdf' && $b->passos === array(), 'a minuta devolve o PDF e nao grava: ' . json_encode($minuta));
}
[, $devolveu, $b] = pedirJson('est', 'coletados', 'comando/devolver', post: array('chaves' => array('3')), envio: true, permissoes: $com, banco: $nota);
$passos = implode("\n", $b->passos);
exigir(($devolveu['ok'] ?? false) === true && str_contains($passos, "T005_Flag_Status = '4'") && str_contains($passos, 'Retornou pedido para Aguardando Coleta') && str_contains($passos, 'T005_C004_Id = 3'), 'devolve o coletado para aguardando coleta: ' . $passos);
$ocupado = (new BancoFalso(array(array('T007_Id' => '3', 'T005_Id' => '9', 'T005_Flag_Status' => '5'))))->quando('fx_coletado_transporte', array(array('T005_Id' => '80')));
[, $travou] = pedirJson('est', 'coletados', 'comando/devolver', post: array('chaves' => array('3')), envio: true, permissoes: $com, banco: $ocupado);
exigir(($travou['geral'] ?? '') === 'Existem itens faturados por outra empresa, para retornar o pedido é necessário cancelar o pedido gerado na outra empresa.', 'transporte de outra empresa trava: ' . json_encode($travou));
[, $xml, $b] = pedirJson('est', 'coletados', 'celula', post: array('chave' => '3', 'campo' => 'T007_Flag_Enviar_XML_Transportadora', 'valor' => 'S'), envio: true, permissoes: $com, banco: $nota);
exigir(($xml['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T007_Flag_Enviar_XML_Transportadora = 'S'"), 'marca o XML da nota: ' . json_encode($b->passos));
[, $xml] = pedirJson('est', 'coletados', 'celula', post: array('chave' => '3', 'campo' => 'T007_Flag_Enviar_XML_Transportadora', 'valor' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso(array(array('T007_Id' => '3'))))->quando('fx_coletado', array()));
exigir(($xml['ok'] ?? true) === false, 'nota de outra empresa nao marca o XML: ' . json_encode($xml));

$banco = new BancoFalso();
[, $divergencias] = pedirJson('est', 'divergenciaspedido', '', 'pagina=1', permissoes: $com, banco: $banco);
$titulos = array_column($divergencias['colunas'] ?? array(), 'rotulo');
exigir($titulos === array('Código', 'Descrição', 'Marca', 'Unidade', 'Qtd. Pedido', 'Qtd. Separado', 'Estoque Atual', 'Local', 'Tipo'), 'divergencias: ' . json_encode($titulos));
exigir(str_contains($banco->ultima('T006_Flag_Divergencia'), 'T006_C004_Id = 3') && str_contains($banco->ultima('T006_Flag_Divergencia'), "T006_Flag_Divergencia = 'S'"), 'divergencia da empresa');
$item = (new BancoFalso(array(array('T006_Id' => '6', 'T005_Id' => '9', 'D009_Id' => '15', 'T006_Codigo_Produto' => 'ABC'))))->quando('fx_divergencia_ja', array());
[, $lancou, $b] = pedirJson('est', 'divergenciaspedido', 'comando/divergencia', post: array('chaves' => array('6'), 'quantidade' => '2', 'operacao' => 'S'), envio: true, permissoes: $com, banco: $item);
$passos = implode("\n", $b->passos);
exigir(($lancou['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T001') && str_contains($passos, 'T001_T006_Id') && str_contains($passos, "'S'") && str_contains($passos, 'Divergencia Ped.9'), 'lanca o movimento do item: ' . $passos);
[, $lancou] = pedirJson('est', 'divergenciaspedido', 'comando/divergencia', post: array('chaves' => array('6'), 'quantidade' => '2', 'operacao' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso(array(array('T001_Id' => '1', 'T006_Id' => '6', 'T005_Id' => '9', 'D009_Id' => '15', 'T006_Codigo_Produto' => 'ABC')))));
exigir(($lancou['geral'] ?? '') === 'Este item já tem divergência de estoque.', 'item que ja tem movimento nao lanca de novo: ' . json_encode($lancou));
[, $lancou] = pedirJson('est', 'divergenciaspedido', 'comando/divergencia', post: array('chaves' => array('6'), 'quantidade' => '2', 'operacao' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso())->quando('fx_divergencia_item', array()));
exigir(($lancou['ok'] ?? true) === false, 'item de outra empresa nao lanca: ' . json_encode($lancou));

$banco = new BancoFalso();
[, $geral] = pedirJson('est', 'geral', '', 'pagina=1', permissoes: $com, banco: $banco);
$titulos = array_column($geral['colunas'] ?? array(), 'rotulo');
exigir($titulos === array('Emissão', 'Saída', 'Pedido', 'Cliente', 'Observação', 'Transportadora', 'Tipos', 'Vendedor', 'Status', 'NF', 'Quem separou', 'Coleta'), 'geral: ' . json_encode($titulos));
$sql = $banco->ultima('FROM T005');
exigir(str_contains($sql, 'T005_C004_Id = 3') && !str_contains($sql, 'T005_Flag_Status IN'), 'geral da empresa, em qualquer status: ' . $sql);
$pedido = new BancoFalso(array(array('T005_Id' => '9')));
[, $coleta, $b] = pedirJson('est', 'geral', 'celula', post: array('chave' => '9', 'campo' => 'T005_Flag_Coleta', 'valor' => 'S'), envio: true, permissoes: $com, banco: $pedido);
exigir(($coleta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T005_Flag_Coleta = 'S'"), 'marca a coleta: ' . json_encode($b->passos));
[, $coleta] = pedirJson('est', 'geral', 'celula', post: array('chave' => '9', 'campo' => 'T005_Flag_Coleta', 'valor' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso(array(array('T005_Id' => '9'))))->quando('fx_geral', array()));
exigir(($coleta['ok'] ?? true) === false, 'pedido de outra empresa nao marca a coleta: ' . json_encode($coleta));

$banco = new BancoFalso();
[, $retornados] = pedirJson('est', 'retornados', '', 'pagina=1', permissoes: $com, banco: $banco);
$titulos = array_column($retornados['colunas'] ?? array(), 'rotulo');
exigir($titulos === array('Box', 'Código', 'Descrição', 'Marca', 'Unidade', 'Estoque Atual', 'Qtd Para Separar', 'Qtd Separado', 'Local'), 'retornados: ' . json_encode($titulos));
exigir(str_contains($banco->ultima('T238'), 'T005_C004_Id = 3') && str_contains($banco->ultima('T238'), 'T006_Quantidade_Separacao > 0'), 'retornados da empresa, so o que voltou separado');
$linha = new BancoFalso(array(array('T238_Id' => '4')));
[, $encerrou, $b] = pedirJson('est', 'retornados', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: $com, banco: $linha);
exigir(($encerrou['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'DELETE FROM T238'), 'a linha encerrada sai da fila: ' . json_encode($b->passos));
[, $encerrou] = pedirJson('est', 'retornados', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso(array(array('T238_Id' => '4'))))->quando('fx_retornado', array()));
exigir(($encerrou['geral'] ?? '') === 'Este registro não é desta tela.', 'retorno de outra empresa nao sai: ' . json_encode($encerrou));

$banco = new BancoFalso();
[, $correios] = pedirJson('est', 'correios', '', 'pagina=1', permissoes: $com, banco: $banco);
$titulos = array_column($correios['colunas'] ?? array(), 'rotulo');
exigir($titulos === array('Postagem', 'Transportadora', 'Destinatário', 'Nota fiscal', 'Endereço', 'Tamanho', 'Peso', 'Valor declarado', 'Serviço', 'Cód. de rastreio', 'Data postagem', 'Retorno postagem'), 'correios: ' . json_encode($titulos));
exigir(str_contains($banco->ultima('T268'), 'T268_C004_Id = 3'), 'correios da empresa: ' . $banco->ultima('T268'));
$postagem = new BancoFalso(array(array('T268_Id' => '5', 'T268_Flag_Postagem' => 'S')));
[, $marcou, $b] = pedirJson('est', 'correios', 'celula', post: array('chave' => '5', 'campo' => 'T268_Flag_Postagem', 'valor' => 'S'), envio: true, permissoes: $com, banco: $postagem);
$passos = implode("\n", $b->passos);
exigir(($marcou['ok'] ?? false) === true && str_contains($passos, "T268_Flag_Postagem = 'S'") && str_contains($passos, 'T268_C007_Id_Postagem = 7') && str_contains($passos, 'T268_Data_Hora_Postagem = NOW()'), 'marca quem postou e a hora: ' . $passos);
[, $apagou, $b] = pedirJson('est', 'correios', 'comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: $com, banco: $postagem);
exigir(($apagou['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'DELETE FROM T268'), 'exclui o lancamento: ' . json_encode($b->passos));
[, $marcou] = pedirJson('est', 'correios', 'celula', post: array('chave' => '5', 'campo' => 'T268_Flag_Postagem', 'valor' => 'S'), envio: true, permissoes: $com, banco: (new BancoFalso(array(array('T268_Id' => '5'))))->quando('fx_correio', array()));
exigir(($marcou['ok'] ?? true) === false, 'postagem de outra empresa nao marca: ' . json_encode($marcou));

$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$menu = array();
foreach ($fonte as $entrada) {
    $menu[$entrada['grupo'] . '|' . $entrada['nome']] = $entrada;
}
exigir(!isset($menu['Estoque|Expedição Mercadorias']), 'o menu Estoque não tem mais Expedição Mercadorias');
foreach ($fonte as $entrada) {
    exigir(!str_contains((string) ($entrada['legado'] ?? ''), 'est002ContentPrincipal'), 'a ação do Hardness dessa entrada saiu: ' . ($entrada['nome'] ?? ''));
}
$achar = static fn (): ?string => null;
foreach (array('EXP', 'EST002', 'EXL') as $codigo) {
    $foi = Ir::resolver($fonte, $codigo, $achar);
    exigir(($foi['dados']['tela'] ?? '') === 'est/expedicao', 'o Ir para ' . $codigo . ' abre a Expedição nova: ' . json_encode($foi['dados'] ?? null));
}
$nova = $menu['Estoque|Expedição (nova)'];
exigir(($nova['tela'] ?? '') === 'est/expedicao' && ($nova['c029'] ?? null) === 20, 'a expedicao nova continua a mesma: ' . json_encode($nova));

echo "ok\n";
