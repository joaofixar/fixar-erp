<?php

// Ticket 20: enviar a cotação para análise, aprovar ou não liberar na lista de análise (C029 173) e
// cancelar com motivo (comando da ficha de est/cotacoes).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Cotacoes\Cancelamento;
use Fx\Prog\Est\Cotacoes\Liberacao;
use Fx\Prog\Est\Cotacoesanalise\Regras;

// A cotação 700 é da empresa 3 e está em análise; o motivo de cancelamento 5 existe.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando("WHERE T218_Id = 700 AND T218_C004_Id = 3 AND T218_Flag_Perdido != 'S' AND T218_Flag_Status_Liberacao = '1'", array(array('1' => '1')))
    ->quando('SELECT T218_Flag_Perdido FROM T218', array(array('T218_Flag_Perdido' => 'N')))
    ->quando('FROM D047', array(array('D047_Id' => '5', 'D047_Descricao_Motivo' => 'PRECO')))
    ->quando('FROM T224', array())
    ->quando('FROM T220', array(array('prazo' => '45')))
    ->quando('T218_Valor_Total_Produtos AS total', array(array('confirmado' => '0', 'total' => '180')))
    ->quando('SUM(T219_Valor_Preco_Original * T219_Quantidade)', array(array('original' => '200', 'tabela' => '180')));
$ficha = static fn (string $nome, array $post, ?BancoFalso $b = null, array $permissoes = array(170)): array => pedirJson('est', 'cotacoes', 'comando/' . $nome, post: $post + array('chave' => '700'), envio: true, permissoes: $permissoes, banco: $b ?? $banco(), usuario: 7);
$analise = static fn (string $nome, array $post, ?BancoFalso $b = null, array $permissoes = array(173)): array => pedirJson('est', 'cotacoesanalise', 'comando/' . $nome, post: $post + array('chaves' => array('700'), 'aba' => ''), envio: true, permissoes: $permissoes, banco: $b ?? $banco(), usuario: 7);

// Enviar para análise (EST015.php:4790).
[, $resposta, $b] = $ficha('analise', array());
exigir(($resposta['ok'] ?? false) === true && in_array("UPDATE T218 SET T218_Flag_Status_Orcamento = 'L', T218_Flag_Status_Liberacao = '1', T218_Flag_PDF_Impresso = 'N', T218_Motivo_Pedido_Liberacao = '' WHERE T218_Id = 700", $b->passos, true), 'envia: ' . json_encode($b->passos));
[, $resposta] = $ficha('analise', array(), $banco(array('SELECT T218_Flag_Perdido FROM T218' => array(array('T218_Flag_Perdido' => 'S')))));
exigir(($resposta['geral'] ?? '') === Liberacao::CANCELADA, 'cancelada nao vai para analise: ' . json_encode($resposta));

// A lista de análise: em análise, da empresa, sem as canceladas; não inclui; a aba no S.R.M. só com a 173.
[$status, $lista, $b] = pedirJson('est', 'cotacoesanalise', '', 'pagina=1', permissoes: array(173), banco: $banco());
$sql = $b->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T218_Flag_Status_Liberacao = '1'") && str_contains($sql, "T218_Flag_Perdido != 'S'") && str_contains($sql, 'T218_C004_Id = 3'), 'a lista: ' . $status . ' ' . $sql);
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array('aprovar', 'reprovar') && json_encode($lista['incluir'] ?? null) !== 'true', 'aprovar e nao liberar, sem incluir: ' . json_encode($lista['comandos'] ?? null));
[$status] = pedirJson('est', 'cotacoesanalise', '', 'pagina=1', permissoes: array(170), banco: $banco());
exigir($status === 403, 'a lista sem a 173: ' . $status);
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 173), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Análise de Cotação' => '/fx/est/cotacoesanalise/', 'Análise de OC' => '/fx/est/ordemanalise/'), 'a aba no S.R.M.: ' . json_encode($srm['abas'] ?? null));

// Aprovar (7865-7885): quem aprovou, o prazo médio das parcelas, o desconto de 10% e o saldo futuro dos itens.
[, $resposta, $b] = $analise('aprovar', array());
$sql = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($sql, "UPDATE T218 SET T218_Liberou_Alcada_C007_Id = 7, T218_Liberou_Alcada_Data = NOW()") && str_contains($sql, "T218_Flag_Status_Orcamento = 'A'")
    && str_contains($sql, "T218_Flag_Status_Liberacao = '2'") && str_contains($sql, 'T218_Liberou_Alcada_Prazo_Medio = 45,') && str_contains($sql, 'T218_Liberou_Alcada_Desconto = 10,')
    && str_contains($sql, 'SET T219_Liberou_Alcada_Saldo_Futuro = D009_Quantidade_Estoque_Liquido - IF(T219_Quantidade_Confirmada > 0') && end($b->passos) === 'COMMIT', 'aprova: ' . $sql);
[, $resposta] = $analise('aprovar', array('chaves' => array()));
exigir(($resposta['ok'] ?? true) === false, 'aprovar sem marcar: ' . json_encode($resposta));
[$status] = $analise('aprovar', array(), null, array(170));
exigir($status === 403, 'aprovar sem a 173: ' . $status);

// Não liberar (7798-7830): com motivo.
[, $resposta, $b] = $analise('reprovar', array('motivo' => "preço d'outro"));
$sql = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($sql, "T218_Flag_Status_Orcamento = 'N'") && str_contains($sql, "T218_Liberou_Alcada_Observacao_Nao_Liberado = 'preço d\\'outro', T218_Flag_Status_Liberacao = '3'")
    && str_contains($sql, 'WHERE T218_Id IN (700)'), 'nao libera: ' . $sql);
[, $resposta] = $analise('reprovar', array('motivo' => '  '));
exigir(($resposta['erros']['motivo'] ?? '') === Liberacao::MOTIVO, 'nao liberar sem motivo: ' . json_encode($resposta));

// O desconto bruto (precopadraoVendaProduto) e sem preço original.
$contexto = new Fx\Framework\Contexto(banco: $banco(array('T218_Valor_Total AS total' => array(array('confirmado' => '50', 'total' => '50')),
    'SUM(T219_Valor_Preco_Original_Bruto * T219_Quantidade_Confirmada)' => array(array('original' => '0', 'tabela' => '0')))), empresa: 3, configuracoes: array('precopadraoVendaProduto' => 'bruto'));
exigir(Liberacao::desconto($contexto, '700') === 0.0, 'desconto sem preco original');

// Cancelar (EST015.php:3335-3392): solta requisição e pedido, cancela os itens e perde a cotação.
$observacao = 'Fornecedor sem estoque do item';
[, $resposta, $b] = $ficha('cancelar', array('motivo' => '5', 'observacao' => $observacao));
exigir(($resposta['ok'] ?? false) === true && $b->passos === array(
    'UPDATE T004 SET T004_T219_Id = 0 WHERE T004_T219_Id IN (SELECT T219_Id FROM T219 WHERE T219_T218_Id = 700)',
    'UPDATE T006 SET T006_T219_Id = 0 WHERE T006_T219_Id IN (SELECT T219_Id FROM T219 WHERE T219_T218_Id = 700)',
    "UPDATE T219 SET T219_Flag_Cancelado = 'S', T219_T004_Id = 0, T219_T006_Id = 0 WHERE T219_T218_Id = 700",
    "UPDATE T218 SET T218_Observacao_Orcamento_Perdido = '" . $observacao . "', T218_D047_Id = 5, T218_Flag_Perdido = 'S' WHERE T218_Id = 700",
    'COMMIT'), 'cancela: ' . json_encode($b->passos));
[, $resposta] = $ficha('cancelar', array('motivo' => '9', 'observacao' => 'curta'));
exigir(($resposta['erros'] ?? array()) === array('motivo' => Cancelamento::MOTIVO, 'observacao' => Cancelamento::CURTA), 'motivo e observacao: ' . json_encode($resposta));
[, $resposta] = $ficha('cancelar', array('motivo' => '5', 'observacao' => $observacao), $banco(array('FROM T224' => array(array('T224_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === Cancelamento::COM_OC, 'com OC: ' . json_encode($resposta));
[, $resposta] = $ficha('cancelar', array('motivo' => '5', 'observacao' => $observacao), $banco(array('SELECT T218_Flag_Perdido FROM T218' => array(array('T218_Flag_Perdido' => 'S')))));
exigir(($resposta['geral'] ?? '') === Cancelamento::JA_CANCELADA, 'ja cancelada: ' . json_encode($resposta));
[$status] = $ficha('cancelar', array('motivo' => '5', 'observacao' => $observacao), null, array());
exigir($status === 403, 'cancelar sem a 170: ' . $status);

echo "ok\n";
