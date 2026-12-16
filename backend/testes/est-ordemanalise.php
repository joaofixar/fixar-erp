<?php

// Análise da OC, ticket 25: o analista aprova ou não libera, com motivo. Só a C029 173.
// est016AprovarPedido (EST016.php:5211) e est016NaoLiberarPedido (5170).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando("T224_Id = '500' AND T224_C004_Id = '3'", array(array('T224_Id' => '500')))
    ->quando("T224_Id = '7'", array())
    ->quando('fx_aprovar_oc', array(array('T224_Valor_Total' => '87', 'T224_Flag_Coleta' => 'N')))
    ->quando('fx_desconto_oc', array(array('Total_Pedido' => '100', 'Total_Tabela' => '80')))
    ->quando('fx_prazo_oc', array(array('PrazoMedio' => '15')));
$comando = static fn (string $nome, array $post = array(), ?BancoFalso $b = null, array $permissoes = array(173), array $hardness = array()): array => pedirJson('est', 'ordemanalise', 'comando/' . $nome, post: $post + array('chave' => '500'), envio: true, permissoes: $permissoes, banco: $b ?? $banco(), hardness: $hardness);

[$status] = $comando('aprovar', array(), null, array());
exigir($status === 403, 'aprovar sem a C029: ' . $status);
[$status] = $comando('naoLiberar', array('motivo' => 'preco alto'), null, array());
exigir($status === 403, 'negar sem a C029: ' . $status);

[, $resposta] = $comando('aprovar', array('chave' => '7'));
exigir(($resposta['ok'] ?? true) === false, 'ordem de fora: ' . json_encode($resposta));

[, $resposta] = $comando('naoLiberar', array('motivo' => '  '));
exigir(($resposta['erros']['motivo'] ?? '') === 'Preencha o campo Motivo.', 'sem motivo: ' . json_encode($resposta));

[, $resposta, $b] = $comando('naoLiberar', array('motivo' => 'preco alto'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '2'") && str_contains($passos, "T224_Flag_Status_Liberacao = '3'") && str_contains($passos, 'preco alto') && str_contains($passos, 'T224_Liberou_Alcada_IPV = 0') && str_contains($passos, 'T224_Liberou_Alcada_Prazo_Medio = 0') && str_contains($passos, 'T224_Liberou_Alcada_Desconto = 0') && str_contains($passos, "T224_Flag_Visualizou_Liberacao = 'N'") && str_contains($passos, 'T224_Liberou_Alcada_C007_Id = 7'), 'nao libera: ' . $passos);

[, $resposta, $b] = $comando('aprovar');
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '3'") && str_contains($passos, "T224_Flag_Status_Liberacao = '2'") && str_contains($passos, "T224_Liberou_Alcada_Valor_Total = '87'") && str_contains($passos, "T224_Liberou_Alcada_Desconto = '20'") && str_contains($passos, "T224_Liberou_Alcada_Prazo_Medio = '15'") && str_contains($passos, 'T224_Liberou_Alcada_IPV = T224_IPV') && str_contains($passos, "T224_Liberou_Alcada_Observacao_Nao_Liberado = ''") && str_contains($passos, 'T225_Liberou_Alcada_Saldo_Futuro = D009_Quantidade_Estoque_Liquido - T225_Quantidade') && str_contains($passos, 'D009_Id = T225_D009_Id'), 'aprova: ' . $passos);

[, $resposta, $b] = $comando('aprovar', array(), $banco(array('fx_aprovar_oc' => array(array('T224_Valor_Total' => '87', 'T224_Flag_Coleta' => 'S')))));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T224_Flag_Status = '5'"), 'aprova com coleta: ' . json_encode($b->passos));

[, $resposta, $b] = $comando('aprovar', array(), null, array(173), array('C031' => array('precopadraoVendaProduto' => 'bruto')));
exigir(str_contains($b->ultima('fx_desconto_oc'), 'T225_Valor_Preco_Original_Bruto') && str_contains(implode("\n", $b->passos), "T224_Liberou_Alcada_Desconto = '20'"), 'desconto bruto: ' . $b->ultima('fx_desconto_oc'));

[, $resposta, $b] = $comando('aprovar', array(), $banco(array('fx_desconto_oc' => array(array('Total_Pedido' => '0', 'Total_Tabela' => '0')))));
exigir(str_contains(implode("\n", $b->passos), "T224_Liberou_Alcada_Desconto = '0'"), 'sem base de desconto: ' . json_encode($b->passos));

echo "ok\n";
