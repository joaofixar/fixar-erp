<?php

// Ticket 22, parte 1: o cabeçalho da OC (est016form01 e est016FormIncluirOC, src/hardness3/prog/est/est016/form.php)
// com os gatilhos e a trava da configuracoes/T224.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Ordens\Regras;

[$status] = pedirJson('est', 'ordens', 'form', permissoes: array());
exigir($status === 403, 'sem a C029 171 nao abre a ficha: ' . $status);
[$status, $ficha] = pedirJson('est', 'ordens', 'form', permissoes: array(171), banco: new BancoFalso());
exigir($status === 200 && array_column($ficha['campos'], 'id') === array(
    'T224_Flag_Destino_Produto', 'T224_D024_Id', 'T224_Data_Emissao', 'T224_Flag_ACP', 'T224_D013_Id', 'T224_D006_Id', 'T224_C007_Id_Vendedor_Interno',
    'T224_Data_Entrega', 'T224_Prazo_Entrega', 'T224_Prazos_Pagamentos', 'T224_Flag_Frete', 'T224_D022_Id', 'T224_Valor_Frete', 'T224_D036_Id',
    'T224_Valor_Despesas_Acessorias', 'T224_Flag_Transporte_Coleta', 'T224_D109_Id', 'T224_Hora_Coleta', 'T224_Observacao', 'T224_Observacao_Comercial',
    'T224_Observacao_Nota_Fiscal', 'T224_Observacao_1', 'T224_Observacao_Pagamento', 'T224_Valor_Total_Produtos_Sem_Desconto', 'T224_Valor_Desconto', 'T224_Valor_Total_Servicos',
    'T224_Valor_ICMS_Substituicao_Retencao', 'T224_Valor_Total_IPI', 'T224_Valor_Total_ICMS', 'T224_Valor_Total_Agregados', 'T224_Valor_Troca',
    'T224_IPV', 'T224_Peso_Liquido', 'T224_Valor_Total',
), 'os campos do layout (form.php:87) e os totais (form.php:1807): ' . $status . ' ' . json_encode(array_column($ficha['campos'] ?? array(), 'id')));

$cabecalho = array(
    'T224_Flag_Destino_Produto' => '2', 'T224_D024_Id' => '55', 'T224_Data_Emissao' => '15/12/2026', 'T224_Flag_ACP' => '6', 'T224_D013_Id' => '31',
    'T224_D006_Id' => '12', 'T224_C007_Id_Vendedor_Interno' => '7', 'T224_Data_Entrega' => '', 'T224_Prazo_Entrega' => '10 dias',
    'T224_Prazos_Pagamentos' => 'ignorado', 'T224_Flag_Frete' => '0', 'T224_D022_Id' => '', 'T224_Valor_Frete' => '0,00', 'T224_D036_Id' => '',
    'T224_Valor_Despesas_Acessorias' => '0,00', 'T224_Flag_Transporte_Coleta' => '', 'T224_D109_Id' => '', 'T224_Hora_Coleta' => '',
    'T224_Observacao' => 'urgente', 'T224_Observacao_Comercial' => '', 'T224_Observacao_Nota_Fiscal' => '', 'T224_Observacao_1' => '', 'T224_Observacao_Pagamento' => '',
);

// Incluir: a empresa e o pagamento do fornecedor, a totalização e os prazos (form.php:5465-5503; T224.php:25-28).
$banco = (new BancoFalso(array(array('existe' => '1'))))->quando('FROM D013', array(array('D013_Id' => '31', 'texto' => 'ANA')));
[$status, $resposta, $banco] = pedirJson('est', 'ordens', 'form', post: $cabecalho, envio: true, permissoes: array(171), banco: $banco);
exigir($status === 200 && ($resposta['ok'] ?? false) === true, 'inclui: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_starts_with($banco->passos[0] ?? '', 'INSERT INTO T224 ') && !str_contains($banco->passos[0], 'T224_Prazos_Pagamentos'), 'grava a T224 sem a forma de pagamento: ' . ($banco->passos[0] ?? ''));
foreach (array('T224_C004_Id = 3 WHERE', "T224_Pgto_Parcelas = IF(COALESCE(D024_Quantidade_Parcelas, '') NOT IN ('', '0')", "CALL T224_Gravar_Totalizacao_3('", 'SET T224_Prazos_Pagamentos = T224_Prazos(T224_Id)') as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de incluir sem ' . $trecho . ': ' . $passos);
}
[, $resposta] = pedirJson('est', 'ordens', 'form', post: array('T224_D024_Id' => '', 'T224_Flag_ACP' => '0') + $cabecalho, envio: true, permissoes: array(171), banco: new BancoFalso(array(array('existe' => '1'))));
exigir(isset($resposta['erros']['T224_D024_Id'], $resposta['erros']['T224_Flag_ACP']), 'fornecedor e tipo de documento (T224.php:14-16): ' . json_encode($resposta));

// Alterar: só a OC da empresa; transportadora, totalização de cada item e da OC, prazos (T224.php:38-49).
$daEmpresa = static fn (array $trava = array(), array $mudou = array(array('T224_Id' => '900'))): BancoFalso => (new BancoFalso(array(array('existe' => '1'))))
    ->quando('AND T224_C004_Id = 3', array(array('T224_Id' => '900')))
    ->quando('AS pedidos', $trava === array() ? array(array('T224_Flag_Status' => '0', 'nota' => null, 'pedidos' => '0')) : array($trava))
    ->quando('AND NOT (', $mudou)
    ->quando('FROM D013', array(array('D013_Id' => '31', 'texto' => 'ANA')))
    ->quando('SELECT T225_Id FROM T225', array(array('T225_Id' => '81'), array('T225_Id' => '82')));
[$status, $resposta, $banco] = pedirJson('est', 'ordens', 'form', query: 'acaoId=900', post: $cabecalho, envio: true, permissoes: array(171), banco: $daEmpresa());
exigir($status === 200 && ($resposta['ok'] ?? false) === true, 'altera: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array("T224_Nome_Transportadora = COALESCE(D022_Nome_Empresa, '')", "CALL T225_Gravar_Totalizacao('81')", "CALL T225_Gravar_Totalizacao('82')", "IF(T224_Prazos(T224_Id) = ''", "CALL T224_Gravar_Totalizacao_3('900')") as $trecho) {
    exigir(str_contains($passos, $trecho), 'depois de alterar sem ' . $trecho . ': ' . $passos);
}
// T224.php:47-49: a finalizada com valor pendente volta para o status 9, antes de a OC se totalizar.
$volta = strpos($passos, "UPDATE T224 SET T224_Flag_Status = '9', T224_Nome_Status = T224_Status_Pedido('9', T224_Id) WHERE T224_Id = 900 AND T224_Flag_Status = '10' AND T224_Valor_Pendente > 0");
exigir($volta !== false && $volta < strpos($passos, "CALL T224_Gravar_Totalizacao_3('900')"), 'a finalizada com pendencia volta para 9: ' . $passos);
exigir(!str_contains($passos, 'T225_Valor_Preco_Bruto'), 'o preco bruto dos itens fica: ' . $passos);
[, $resposta, $banco] = pedirJson('est', 'ordens', 'form', query: 'acaoId=900', post: $cabecalho, envio: true, permissoes: array(171), banco: (new BancoFalso(array(array('existe' => '1'))))->quando('AND T224_C004_Id = 3', array()));
exigir(($resposta['ok'] ?? null) !== true && $banco->passos === array(), 'OC de outra empresa nao grava: ' . json_encode($resposta));

// A trava (T224.php:68-115): aprovada só muda as observações; a alçada 4 ou a C029 199 mudam tudo.
$aprovada = array('T224_Flag_Status' => '1', 'nota' => null, 'pedidos' => '0');
[, $resposta, $banco] = pedirJson('est', 'ordens', 'form', query: 'acaoId=900', post: $cabecalho, envio: true, permissoes: array(171), banco: $daEmpresa($aprovada));
exigir(($resposta['geral'] ?? '') === Regras::APROVADA && $banco->passos === array(), 'aprovada nao muda: ' . json_encode($resposta));
$sql = $banco->ultima('AND NOT (');
exigir(str_contains($sql, "COALESCE(T224_D024_Id, '') = COALESCE('55', '')") && !str_contains($sql, 'T224_Observacao'), 'compara sem as observacoes: ' . $sql);
[, $resposta] = pedirJson('est', 'ordens', 'form', query: 'acaoId=900', post: $cabecalho, envio: true, permissoes: array(171), banco: $daEmpresa($aprovada, array()));
exigir(($resposta['ok'] ?? false) === true, 'aprovada muda so as observacoes: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'form', query: 'acaoId=900', post: $cabecalho, envio: true, permissoes: array(171, 199), banco: $daEmpresa($aprovada));
exigir(($resposta['ok'] ?? false) === true, 'com a C029 199 muda a aprovada: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'form', query: 'acaoId=900', post: $cabecalho, envio: true, permissoes: array(171, 199), banco: $daEmpresa(array('T224_Flag_Status' => '1', 'nota' => '4512', 'pedidos' => '0')));
exigir(($resposta['geral'] ?? '') === 'Não é possível alterar OC vinculada a NF-e 4512 já finalizada.', 'NF-e travada: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'form', query: 'acaoId=900', post: $cabecalho, envio: true, permissoes: array(171, 199), banco: $daEmpresa(array('T224_Flag_Status' => '0', 'nota' => '4512', 'pedidos' => '1')));
exigir(($resposta['geral'] ?? '') === Regras::COM_PEDIDO, 'com pedido gerado, a ultima mensagem do legado: ' . json_encode($resposta));

echo "ok\n";
