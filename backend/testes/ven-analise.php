<?php

// As análises comerciais no desktop novo (ven/analiseorcamento e ven/analisepedido, docs/adr/0038):
// a fila da alçada, Negar e Aprovar nativos (docs/adr/0042) e o documento só
// para leitura na janela do C.R.M.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$alcada = static fn (string $flag): BancoFalso => (new BancoFalso())
    ->quando('SELECT C007_Flag_Vendedor FROM C007', array(array('C007_Flag_Vendedor' => $flag)));

// Permissões: cada fila tem a sua C029.
[$status] = pedirJson('ven', 'analiseorcamento', '', 'pagina=1', permissoes: array(14));
exigir($status === 403, 'sem a C029 18 nao le a analise de orcamento');
[$status] = pedirJson('ven', 'analisepedido', '', 'pagina=1', permissoes: array(18));
exigir($status === 403, 'sem a C029 99 nao le a analise de pedido');

// A fila do orçamento: liberação 1, não perdido, da alçada do usuário.
$banco = $alcada('S');
[$status, $lista] = pedirJson('ven', 'analiseorcamento', '', 'pagina=1', permissoes: array(18), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200, 'a lista responde: ' . $status);
exigir(str_contains($sql, "T003_Flag_Status_Liberacao = '1'") && str_contains($sql, "T003_Flag_Perdido != 'S'") && str_contains($sql, "T003_Flag_Alcada = 'S'") && str_contains($sql, 'T003_C004_Id = 3'), 'a fila do orcamento: ' . $sql);
exigir(($lista['incluir']['permitido'] ?? true) === false && ($lista['semIncluir'] ?? false) === true, 'a analise e uma fila: sem Incluir');
exigir(($lista['edicao'] ?? '') === 'livre', 'a linha abre a janela do crm');
exigir(array_column($lista['comandos'], 'nome') === array('aprovarMarcados', 'negarMarcados'), 'aprovar e negar nos marcados');
$negar = $lista['comandos'][1];
exigir(($negar['campos'][0]['id'] ?? '') === 'motivo' && ($negar['campos'][0]['obrigatorio'] ?? false) === true, 'negar pede o motivo');

// Alçada D vê todas.
$banco = $alcada('D');
pedirJson('ven', 'analiseorcamento', '', 'pagina=1', permissoes: array(18), banco: $banco);
exigir(!str_contains($banco->ultima('LIMIT'), 'T003_Flag_Alcada ='), 'a alcada D ve todas: ' . $banco->ultima('LIMIT'));

// A fila do pedido: status 13.
$banco = $alcada('V');
[$status] = pedirJson('ven', 'analisepedido', '', 'pagina=1', permissoes: array(99), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T005_Flag_Status = '13'") && str_contains($sql, "T005_Flag_Alcada = 'V'"), 'a fila do pedido: ' . $sql);

// Negar o orçamento: sem motivo não grava; com motivo, o UPDATE do ven005.
$naFila = static fn (string $flag, string $tabela): BancoFalso => $alcada($flag)
    ->quando('SELECT ' . $tabela . '_Id FROM ' . $tabela, array(array($tabela . '_Id' => '9')))
    ->quando('AS liberacao', array(array('liberacao' => '1', 'total' => '90', 'produtos' => '90', 'produtosConfirmado' => '0', 'situacao' => '13')));
$banco = $naFila('S', 'T003');
[, $recusa] = pedirJson('ven', 'analiseorcamento', 'comando/negarMarcados', post: array('chaves' => array('9'), 'motivo' => '  '), envio: true, permissoes: array(18), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'sem motivo nao nega: ' . json_encode($recusa));
$banco = $naFila('S', 'T003');
[, $negou] = pedirJson('ven', 'analiseorcamento', 'comando/negarMarcados', post: array('chaves' => array('9'), 'motivo' => 'Desconto alto…'), envio: true, permissoes: array(18), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($negou['ok'] ?? false) === true, 'negar anda: ' . json_encode($negou));
exigir(str_contains($sql, "T003_Flag_Status_Orcamento = 'N'") && str_contains($sql, "T003_Flag_Status_Liberacao = '3'") && str_contains($sql, 'T003_Liberou_Alcada_C007_Id = 7') && str_contains($sql, "Observacao_Nao_Liberado = 'Desconto alto...'"), 'o update do ven005, com o motivo em latin1: ' . $sql);
exigir(str_contains($sql, 'UPDATE T003A SET T003A_Liberou_Alcada_Frete = 0 WHERE T003A_T003_Id = 9') && end($banco->passos) === 'COMMIT', 'zera o frete liberado e confirma');
exigir(str_contains($sql, 'INSERT INTO T178') && str_contains($sql, "'Negou na análise comercial. Motivo: Desconto alto...', 'T003:9'"), 'a negacao do orcamento fica no historico: ' . $sql);

// Fora da fila (outra alçada ou já decidido): não grava. O Servico\Json já recusa pela Regras::pertence.
$banco = $alcada('S');
[$status, $fora] = pedirJson('ven', 'analiseorcamento', 'comando/negarMarcados', post: array('chaves' => array('9'), 'motivo' => 'x'), envio: true, permissoes: array(18), banco: $banco);
exigir(($fora['ok'] ?? true) === false && $banco->passos === array(), 'fora da fila nao nega: ' . $status . ' ' . json_encode($fora));

// Negar o pedido: status 15 e a linha da T178.
$banco = $naFila('S', 'T005');
[, $negou] = pedirJson('ven', 'analisepedido', 'comando/negarMarcados', post: array('chaves' => array('9'), 'motivo' => 'Sem crédito'), envio: true, permissoes: array(99), banco: $banco);
$sql = implode("\n", $banco->passos);
exigir(($negou['ok'] ?? false) === true && str_contains($sql, "T005_Flag_Status = '15'") && str_contains($sql, "T005_Flag_Status_Liberacao = '3'"), 'o update do ven013: ' . $sql);
exigir(str_contains($sql, 'INSERT INTO T178') && str_contains($sql, 'NEGADO</b> na análise comercial. <b>Motivo:</b> Sem crédito'), 'o historico do pedido negado: ' . $sql);

// Aprovar é nativo (AlcadaDoDocumento::aprovar): grava o aprovado, a liberação 2 e o histórico.
$banco = $naFila('D', 'T003')
    ->quando('AS original', array(array('original' => '100', 'praticado' => '90')))
    ->quando('AS prazo', array(array('n' => '1', 'prazo' => '28', 'portador' => 'BOLETO')));
[, $aprovou] = pedirJson('ven', 'analiseorcamento', 'comando/aprovarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(18), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($aprovou['ok'] ?? false) === true && !isset($aprovou['continuar']), 'aprovar o orcamento anda sem ponte: ' . json_encode($aprovou));
exigir(str_contains($sql, "T003_Flag_Status_Liberacao = '2'") && str_contains($sql, "T003_Flag_Status_Orcamento = 'A'") && str_contains($sql, "T003_Liberou_Alcada_C007_Id = '7'"), 'o update do ven005: ' . $sql);
exigir(str_contains($sql, "T003_Liberou_Alcada_Prazo_Medio = '28'") && str_contains($sql, "T003_Liberou_Alcada_Desconto = '10'") && str_contains($sql, "T003_Liberou_Portador_Pagamento = 'BOLETO'"), 'grava o que foi aprovado: ' . $sql);
exigir(str_contains($sql, "'Aprovou na análise comercial', 'T003:9'") && end($banco->passos) === 'COMMIT', 'o historico do orcamento aprovado: ' . $sql);

$banco = $naFila('D', 'T005')->quando('AS prazo', array(array('n' => '2', 'prazo' => '45', 'portador' => 'BOLETO')));
[, $aprovou] = pedirJson('ven', 'analisepedido', 'comando/aprovarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(99), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($aprovou['ok'] ?? false) === true, 'aprovar o pedido anda: ' . json_encode($aprovou));
exigir(str_contains($sql, "T005_Flag_Status = '14'") && str_contains($sql, "T005_Flag_Status_Liberacao = '2'") && str_contains($sql, "T005_Liberou_Portador_Pagamento = ''"), 'o update do ven013 (portador so com uma parcela): ' . $sql);
exigir(str_contains($sql, 'T006_Liberou_Alcada_Saldo_Futuro') && str_contains($sql, 'D009_Id = T006_D009_Id') && str_contains($sql, "VALUES ('9', '7', CURRENT_TIMESTAMP(), 'Aprovou na análise comercial'"), 'saldo futuro e historico do pedido: ' . $sql);

// Falha no meio desfaz o documento e diz onde parou.
$banco = $naFila('D', 'T003');
$banco->recusar = array('INSERT INTO T178');
[, $aprovou] = pedirJson('ven', 'analiseorcamento', 'comando/aprovarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(18), banco: $banco, usuario: 7);
exigir(($aprovou['ok'] ?? true) === false && end($banco->passos) === 'ROLLBACK' && str_contains($aprovou['geral'] ?? '', 'Orçamento 9: Não foi possível aprovar.'), 'falha desfaz: ' . json_encode($aprovou));

// O documento na janela é só para leitura: não grava, nem pede aprovação.
$documento = Fx\Prog\Ven\Crm\Analise::documento(new Fx\Framework\Contexto(), 'orcamento', '9');
exigir(is_array($documento) && isset($documento['erro']), 'sem banco responde o erro');
$banco = (new BancoFalso())->quando('FROM T003', array(array('T003_Id' => '9', 'T003_C004_Id' => '3', 'T003_Flag_Status_Orcamento' => 'L')));
[$status, $doc] = pedirJson('ven', 'analiseorcamento', 'consulta/documento', 'tipo=orcamento&id=9', permissoes: array(18), banco: $banco);
exigir($status === 200, 'o documento responde: ' . $status . ' ' . json_encode($doc));
exigir(($doc['gravar']['permitido'] ?? true) === false && !isset($doc['aprovar']) && ($doc['editarItens']['permitido'] ?? true) === false && ($doc['somenteLeitura'] ?? false) === true, 'so leitura: ' . json_encode(array_intersect_key($doc ?? array(), array_flip(array('gravar', 'aprovar', 'editarItens')))));

echo "ok\n";
