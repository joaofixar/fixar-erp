<?php

// Ticket 26: dividir a OC, mudar a empresa, gerar a OT, o pedido de transferência, a coleta e a emergência.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T224_Id FROM T224 WHERE T224_Id = 500 AND T224_C004_Id = 3', array(array('T224_Id' => '500')))
    ->quando('WHERE T224_Id = 7 AND', array())
    ->quando('fx_dividir_item', array(array('T225_Id' => '81', 'T225_Quantidade' => '10', 'T225_D009_Id' => '9', 'T225_T224_Id' => '500')))
    ->quando('fx_d009_empresa', array(array('D009_Id' => '12', 'D009_D049_Id' => '9')))
    ->quando('fx_nota_travada', array(array('T013_Id' => '')))
    ->quando('fx_itens_empresa', array(array('T225_Id' => '81', 'T225_D009_Id' => '9')))
    ->quando('fx_ot_empresa', array(array('T224_Id' => '500', 'T224_C004_Id' => '3', 'T224_C007_Id_Vendedor_Interno' => '7', 'T224_Flag_ACP' => '6', 'T224_Flag_Situacao' => '1', 'T224_Flag_Revenda_Consumidor' => 'N', 'C004_Id' => '4', 'C004_Nome_Abreviado' => 'Filial', 'D024_Nome_Empresa' => 'Filial Ltda')))
    ->quando('fx_cliente_origem', array(array('C004_D024_Id' => '55', 'C004_Nome_Abreviado' => 'Matriz')))
    ->quando('fx_itens_ot', array(array('T225_Id' => '81', 'T225_Quantidade' => '4', 'T225_Codigo_Produto' => 'ABC', 'T225_Descricao_Produto' => 'Parafuso', 'T225_D037_Id' => '1', 'T225_D005_Id' => '2', 'T225_Flag_Origem_Produto' => '0', 'T225_Item' => '1', 'D049_Id' => '9', 'D001_Codigo_Produto' => 'ABC')))
    ->quando('fx_estoque_destino', array(array('D009_Id' => '12', 'D009_Quantidade_Estoque_Liquido' => '10', 'D001_Codigo_Produto' => 'ABC', 'T001_Id' => '3')))
    ->quando('fx_pedido_existente', array(array('T005_Id' => '')))
    ->quando('fx_coleta_oc', array(array('T224_Flag_Tipo' => '1', 'T224_Flag_Status' => '0', 'T224_Prazos_Pagamentos' => '30', 'T224_Flag_Frete' => '0', 'T224_D022_Id' => '1', 'T224_Valor_Frete' => '0', 'T224_Flag_Transporte_Coleta' => '1', 'ValorFrete' => '0')))
    ->quando('fx_estoque_ot', array(array('D009_Quantidade_Estoque_Liquido' => '10', 'D001_Codigo_Produto' => 'ABC', 'C004_Nome_Abreviado' => 'Filial')))
    ->quando('fx_produto_local', array(array('D009_Id' => '8', 'D001_Codigo_Produto' => 'ABC', 'D001_Descricao_Produto' => 'Parafuso', 'D001_D037_Id' => '1', 'D009_D001_Id' => '70', 'D049_Origem_Mercadoria' => '0', 'D009_Origem_Mercadoria' => '')))
    ->quando("C031_Campo = 'statusInicialPedido'", array(array('C031_Valor' => '1')));
$comando = static fn (string $nome, array $post = array(), ?BancoFalso $b = null, array $permissoes = array(171), array $hardness = array()): array => pedirJson('est', 'ordens', 'comando/' . $nome, post: $post + array('chave' => '500'), envio: true, permissoes: $permissoes, banco: $b ?? $banco(), hardness: $hardness);

[$status] = $comando('dividir', array('empresa' => '4', 'item' => '81', 'quantidade' => '10'), null, array());
exigir($status === 403, 'dividir sem a C029: ' . $status);
[, $resposta] = $comando('dividir', array('chave' => '7', 'empresa' => '4', 'item' => '81', 'quantidade' => '10'));
exigir(($resposta['ok'] ?? true) === false, 'ordem de fora: ' . json_encode($resposta));

[, $resposta, $b] = $comando('dividir', array('empresa' => '4', 'item' => '81', 'quantidade' => '10'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && ($resposta['chave'] ?? '') === '500' && str_contains($passos, "T224_C004_Id, T224_D024_Id") && str_contains($passos, "'4', T224_D024_Id") && str_contains($passos, "T224_Flag_Dividido") && str_contains($passos, "'S'") && str_contains($passos, "'0', 'Pendente'") && str_contains($passos, "T225_T224_Id = '1'") && str_contains($passos, "T225_C004_Id = '4'") && str_contains($passos, "T225_D009_Id = '12'") && str_contains($passos, 'T225_Quantidade_Dividir = 0') && str_contains($passos, 'gerou divisão para ordem de compra 1') && str_contains($passos, 'gerada da divisão da ordem de compra 500'), 'divide o item inteiro: ' . $passos);
[, $resposta] = $comando('dividir', array('empresa' => '4', 'item' => '81', 'quantidade' => '10'), $banco(array('fx_d009_empresa' => array(array('D009_Id' => '')))));
exigir(($resposta['geral'] ?? '') === 'D009_Id não encontrado', 'sem produto na empresa: ' . json_encode($resposta));
[, $resposta, $b] = $comando('dividir', array('empresa' => '4', 'item' => '81', 'quantidade' => '4'));
$passos = implode("\n", $b->passos);
exigir(str_contains($passos, "T225_Quantidade = '6'") && str_contains($passos, "T225_Quantidade, ") && str_contains($passos, "'4'"), 'divide parte da quantidade: ' . $passos);

[, $resposta, $b] = $comando('mudarEmpresa', array('empresa' => '4'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_C004_Id = '4'") && str_contains($passos, "T225_C004_Id = '4'") && str_contains($passos, "T225_D009_Id = '12'") && str_contains($passos, "CALL T224_Gravar_Totalizacao_3('500')"), 'muda a empresa: ' . $passos);
[, $resposta] = $comando('mudarEmpresa', array('empresa' => '4'), $banco(array('fx_nota_travada' => array(array('T013_Id' => '90', 'T013_Numero_Nota_Fiscal' => '123')))));
exigir(($resposta['geral'] ?? '') === 'Não é possível alterar OC vinculada a NF-e 123 já finalizada.', 'nota travada: ' . json_encode($resposta));

[, $resposta, $b] = $comando('pedidoTransferencia');
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T005') && str_contains($passos, "T005_C004_Id, T005_D024_Id, T005_Flag_Status") && str_contains($passos, "'4', '55', '1'") && str_contains($passos, 'INSERT INTO T006') && str_contains($passos, "'ABC'") && str_contains($passos, 'T006_Numero_Pedido_Compra') && str_contains($passos, 'Pedido Gerado via Ordem de Transferência número 500 pela empresa Matriz') && str_contains($passos, 'Aguardando Impressão'), 'gera o pedido com estoque: ' . $passos);
[, $resposta, $b] = $comando('pedidoTransferencia', array(), $banco(array('fx_estoque_destino' => array(array('D009_Id' => '12', 'D009_Quantidade_Estoque_Liquido' => '1', 'D001_Codigo_Produto' => 'ABC', 'T001_Id' => '3')))));
exigir(str_contains(implode("\n", $b->passos), "'4', '55', '0'"), 'pedido sem estoque: ' . json_encode($b->passos));
[, $resposta] = $comando('pedidoTransferencia', array(), $banco(array('fx_ot_empresa' => array(array('T224_Id' => '500', 'T224_C004_Id' => '3', 'C004_Id' => '', 'D024_Nome_Empresa' => 'Fora do grupo')))));
exigir(($resposta['geral'] ?? '') === 'O cliente selecionado não é um cliente do grupo: Fora do grupo', 'fora do grupo: ' . json_encode($resposta));

[, $resposta, $b] = $comando('coleta');
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T224_Flag_Status = '5'"), 'pede a coleta: ' . json_encode($b->passos));
[, $resposta] = $comando('coleta', array(), $banco(array('fx_coleta_oc' => array(array('T224_Flag_Tipo' => '1', 'T224_Flag_Status' => '1', 'T224_Prazos_Pagamentos' => '30', 'T224_Flag_Frete' => '0', 'T224_Flag_Transporte_Coleta' => '1')))));
exigir(($resposta['ok'] ?? true) === false, 'coleta no status 1: ' . json_encode($resposta));
[, $resposta] = $comando('coleta', array(), $banco(array('fx_coleta_oc' => array(array('T224_Flag_Tipo' => '1', 'T224_Flag_Status' => '0', 'T224_Prazos_Pagamentos' => '30', 'T224_Flag_Frete' => '0', 'T224_Flag_Transporte_Coleta' => '')))));
exigir(($resposta['geral'] ?? '') === 'Para solicitar coleta, o campo tipo coleta deve estar preenchido no cabeçalho', 'sem tipo de coleta: ' . json_encode($resposta));

[, $resposta, $b] = $comando('gerarOt', array('chave' => '', 'empresa' => '4', 'produto' => '9', 'quantidade' => '4', 'gerarM5' => 'S'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'T224_Flag_Tipo') && str_contains($passos, "'2'") && str_contains($passos, 'INSERT INTO T225') && str_contains($passos, "'ABC'") && str_contains($passos, "D009_Quantidade_Comprar = '0'"), 'gera a OT: ' . $passos);
[, $resposta] = $comando('gerarOt', array('chave' => '', 'empresa' => '4', 'produto' => '9', 'quantidade' => '20', 'gerarM5' => 'N'));
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'não possui estoque suficiente'), 'OT sem estoque: ' . json_encode($resposta));

[, $resposta] = $comando('faturarEmergencia', array('observacao' => 'urgente', 'credito' => '3'), null, array(171));
exigir(($resposta['ok'] ?? true) === false, 'emergencia sem a 87: ' . json_encode($resposta));
[, $resposta, $b] = $comando('faturarEmergencia', array('observacao' => 'urgente', 'credito' => '3'), null, array(171, 87), array('C031' => array('permissaoFaturarEmergencia' => 'S')));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '3'") && str_contains($passos, 'urgente') && str_contains($passos, "T224_Liberacao_Credito_Id = '3'") && str_contains($passos, 'Aguardando Emissão NF'), 'fatura emergencia: ' . $passos);

echo "ok\n";
