<?php

// Status da ordem de compra, ticket 24: cancelar, reativar, finalizar, voltar a pendente e processar vencidas.
// Cada mudança grava a T228.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T224_Id FROM T224 WHERE T224_Id = 500 AND T224_C004_Id = 3', array(array('T224_Id' => '500')))
    ->quando('WHERE T224_Id = 7 AND', array())
    ->quando('fx_status_oc', array(array('T224_Flag_Status' => '12', 'T224_Flag_Tipo' => '1')))
    ->quando('fx_finalizar_oc', array(array('T224_Flag_Status' => '3', 'T224_Valor_Pendente' => '0', 'Percent' => '100')))
    ->quando('fx_vencidas_oc', array(array('T224_Id' => '500')))
    ->quando('T225_Id = 81 AND T224_C004_Id = 3', array(array('T225_Id' => '81', 'T225_T224_Id' => '500')))
    ->quando('fx_item_oc', array(array('T225_T224_Id' => '500', 'T225_D009_Id' => '9')));
$comando = static fn (string $nome, array $post = array(), ?BancoFalso $b = null, array $permissoes = array(171), array $hardness = array()): array => pedirJson('est', 'ordens', 'comando/' . $nome, post: $post + array('chave' => '500'), envio: true, permissoes: $permissoes, banco: $b ?? $banco(), hardness: $hardness);

[$status] = $comando('cancelar', array('observacao' => 'sem estoque'), null, array());
exigir($status === 403, 'cancelar sem a C029: ' . $status);
[, $resposta] = $comando('cancelar', array('chave' => '7', 'observacao' => 'sem estoque'));
exigir(($resposta['ok'] ?? true) === false, 'ordem de fora: ' . json_encode($resposta));

[, $resposta] = $comando('cancelar', array('observacao' => '  '));
exigir(($resposta['erros']['observacao'] ?? '') === 'Necessario o preenchimento do campo: Observação', 'sem observacao: ' . json_encode($resposta));

$alcada = array('nivelAlcada' => 4);
$aberta = $banco(array('fx_status_oc' => array(array('T224_Flag_Status' => '0', 'T224_Flag_Tipo' => '1'))));
[, $resposta] = $comando('cancelar', array('observacao' => 'sem estoque'), $aberta);
exigir(($resposta['geral'] ?? '') === 'Cancelar a ordem pede a alçada 4.', 'sem alcada: ' . json_encode($resposta));
[, $resposta] = $comando('cancelar', array('observacao' => 'sem estoque'), null, array(171), $alcada);
exigir(($resposta['geral'] ?? '') === 'Esta ordem não se cancela neste status.', 'status 12: ' . json_encode($resposta));
[, $resposta, $b] = $comando('cancelar', array('observacao' => 'sem estoque'), $aberta, array(171), $alcada);
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '11'") && str_contains($passos, 'Pedido Cancelado') && str_contains($passos, 'SEM ESTOQUE') && str_contains($passos, 'T225_T219_Id = 0') && str_contains($passos, 'T006_T225_Id = 0'), 'cancela a ordem: ' . $passos);
[, $resposta, $b] = $comando('cancelar', array('observacao' => 'sem estoque'), $banco(array(
    'fx_status_oc' => array(array('T224_Flag_Status' => '0', 'T224_Flag_Tipo' => '1')),
    'T224_T224_Id_Origem' => array(array('T224_Id' => '501')),
)), array(171), $alcada);
exigir(str_contains(implode("\n", $b->passos), 'WHERE T224_Id = 501'), 'cancela a filha: ' . json_encode($b->passos));

[, $resposta, $b] = $comando('reativar');
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T224_Flag_Status = ''") && str_contains(implode("\n", $b->passos), 'Reativado'), 'reativa: ' . json_encode($b->passos));
[, $resposta] = $comando('reativar', array(), $banco(array('fx_status_oc' => array(array('T224_Flag_Status' => '0', 'T224_Flag_Tipo' => '1')))));
exigir(($resposta['geral'] ?? '') === 'Só a ordem vencida se reativa.', 'reativar fora do vencido: ' . json_encode($resposta));
[, $resposta] = $comando('reativar', array(), $banco(array('fx_status_oc' => array(array('T224_Flag_Status' => '12', 'T224_Flag_Tipo' => '2')))));
exigir(($resposta['geral'] ?? '') === 'Este comando vale para a ordem de compra.', 'reativar transferencia: ' . json_encode($resposta));

[, $resposta, $b] = $comando('retornar', array(), $banco(array('fx_status_oc' => array(array('T224_Flag_Status' => '3', 'T224_Flag_Tipo' => '1')))));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '0'") && str_contains($passos, "T224_Flag_Status_Liberacao = '0'") && str_contains($passos, 'Ordem de Compra retornada'), 'volta a pendente: ' . $passos);

[, $resposta, $b] = $comando('finalizar');
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T224_Flag_Status = '13'") && str_contains(implode("\n", $b->passos), 'OC finalizada manual'), 'finaliza sem nota: ' . json_encode($b->passos));
[, $resposta, $b] = $comando('finalizar', array(), null, array(171), array('C031' => array('obrigatorioOCNotaFiscalCompra' => 'S')));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T224_Flag_Status = '13'"), 'finaliza com nota recebida: ' . json_encode($b->passos));
$comNota = array('C031' => array('obrigatorioOCNotaFiscalCompra' => 'S'));
[, $resposta] = $comando('finalizar', array(), $banco(array('fx_finalizar_oc' => array(array('T224_Flag_Status' => '3', 'T224_Valor_Pendente' => '10', 'Percent' => '100')))), array(171), $comNota);
exigir(($resposta['geral'] ?? '') === 'OC possui valor pendente, favor verificar.', 'com saldo: ' . json_encode($resposta));
[, $resposta, $b] = $comando('finalizar', array(), $banco(array('fx_finalizar_oc' => array(array('T224_Flag_Status' => '3', 'T224_Valor_Pendente' => '0', 'Percent' => '40')))), array(171), $comNota);
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T224_Flag_Status = '9'"), 'finaliza parcial: ' . json_encode($b->passos));
[, $resposta] = $comando('finalizar', array(), $banco(array('fx_finalizar_oc' => array(array('T224_Flag_Status' => '5', 'Status' => 'Coletar', 'T224_Valor_Pendente' => '0', 'Percent' => '100')))), array(171), $comNota);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'concluir a coleta'), 'em coleta: ' . json_encode($resposta));
[, $resposta] = $comando('finalizar', array(), $banco(array('fx_status_oc' => array(array('T224_Flag_Status' => '10', 'T224_Flag_Tipo' => '1')))));
exigir(($resposta['geral'] ?? '') === 'OC já está finalizada, não é permitido finalizar novamente.', 'ja finalizada: ' . json_encode($resposta));

[, $resposta, $b] = $comando('processarVencidas', array('chave' => ''), null, array(171), array('C031' => array('PrazoVencerOrdemCompra' => '30')));
$passos = implode("\n", $b->passos);
$busca = $b->ultima('fx_vencidas_oc');
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '12'") && str_contains($passos, 'WHERE T224_Id = 500') && str_contains($passos, 'Pedido Vencido') && str_contains($busca, "T224_C004_Id = '3'") && str_contains($busca, "DATEDIFF(CURDATE(), T224_Data_Emissao) > '30'") && str_contains($busca, 'T224_Flag_Status != 8') && str_contains($busca, 'T224_Flag_Status != 12') && str_contains($busca, "T013_Flag_Travar_Nota != 'S'"), 'vence a ordem: ' . $busca . "\n" . $passos);
[, $resposta] = $comando('processarVencidas', array('chave' => ''), $banco(array('fx_vencidas_oc' => array())), array(171), array('C031' => array('PrazoVencerOrdemCompra' => '30')));
exigir(($resposta['geral'] ?? '') === 'Não foram encontrada ordens de compra para processar', 'sem vencida: ' . json_encode($resposta));

[$status] = pedirJson('est', 'ordemprodutos', 'comando/cancelarItem', post: array('chave' => '81', 'observacao' => 'trocou'), envio: true, permissoes: array(), banco: $banco());
exigir($status === 403, 'cancelar item sem a C029: ' . $status);
[, $resposta] = pedirJson('est', 'ordemprodutos', 'comando/cancelarItem', post: array('chave' => '81', 'observacao' => 'trocou'), envio: true, permissoes: array(171), banco: $banco(array('fx_item_oc' => array(array('T225_T224_Id' => '500', 'T225_Flag_Cancelada' => 'S')))));
exigir(($resposta['geral'] ?? '') === 'Este item já foi cancelado ou já entrou em nota.', 'item cancelado: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordemprodutos', 'comando/cancelarItem', post: array('chave' => '81', 'observacao' => 'trocou'), envio: true, permissoes: array(171), banco: $banco(array('fx_item_oc' => array(array('T225_T224_Id' => '500', 'T014_Id' => '9')))));
exigir(($resposta['geral'] ?? '') === 'Este item já foi cancelado ou já entrou em nota.', 'item com nota: ' . json_encode($resposta));
[, $resposta, $b] = pedirJson('est', 'ordemprodutos', 'comando/cancelarItem', post: array('chave' => '81', 'observacao' => 'trocou'), envio: true, permissoes: array(171), banco: $banco());
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T225_Flag_Cancelada = 'S'") && str_contains($passos, 'T225_T219_Id = 0') && str_contains($passos, "CALL T224_Gravar_Totalizacao_3('500')") && str_contains($passos, 'Item cancelado') && str_contains($passos, 'TROCOU'), 'cancela o item: ' . $passos);

// Liberar (verificaAlcada e enviarParaAnalise): dentro da alçada aprova; fora, vai para a fila da análise.
$pendente = static fn (string $limite, array $mais = array()): BancoFalso => $banco($mais + array(
    'fx_status_oc' => array(array('T224_Flag_Status' => '0', 'T224_Flag_Tipo' => '1')),
    'fx_valor_oc' => array(array('T224_Valor_Total' => '87', 'T224_D024_Id' => '9')),
    'fx_limites_oc' => array(array('C007_Id' => '7', 'C007_Alcada_OC_Empresa_Grupo' => 'G', 'C007_Valor_Maximo_OC' => $limite,
        'C007_Valor_Maximo_OC_Mes' => '100000', 'C007_Valor_Maximo_OC_Fornecedor' => '100000', 'C007_Valor_Maximo_OC_Dia' => '100000')),
    'fx_totais_oc' => array(array('mes' => '0', 'fornecedor' => '0', 'dia' => '0')),
    'fx_alcada_oc' => array(),
    'fx_aprovar_oc' => array(array('T224_Valor_Total' => '87', 'T224_Flag_Coleta' => 'N')),
));
[, $resposta, $b] = $comando('liberar', array(), $pendente('100'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status_Liberacao = '2'") && str_contains($passos, 'OC liberada'), 'liberar dentro da alcada: ' . $passos);
[, $resposta, $b] = $comando('liberar', array(), $pendente('50'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '1'") && str_contains($passos, 'Enviada para análise') && !str_contains($passos, "T224_Flag_Status_Liberacao = '2'") && str_contains((string) ($resposta['mensagem'] ?? ''), 'Sem limite'), 'fora da alcada vai para a analise: ' . $passos);
[, $resposta] = $comando('liberar', array(), $banco(array('fx_status_oc' => array(array('T224_Flag_Status' => '3', 'T224_Flag_Tipo' => '1')))));
exigir(($resposta['geral'] ?? '') === 'Só a ordem pendente ou negada se libera.', 'aprovada nao libera de novo: ' . json_encode($resposta));

echo "ok\n";
