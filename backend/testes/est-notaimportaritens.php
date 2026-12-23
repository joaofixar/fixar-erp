<?php

// Itens puxados de OC, OS e de outra nota (EST004.php:5215, 5866, 6019, 6586) e o vínculo do produto.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Notasrecebidas\Nota;
use Fx\Prog\Est\Notasrecebidas\Origem;

/** @param array<string, array<int, array<string, mixed>>> $antes */
function bancoNota(array $antes = array()): BancoFalso
{
    $banco = new BancoFalso(array(array('T013_Id' => '900')));
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando('fx_itens_cab', array(array(
            'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N', 'T013_Chave_Acesso_Nfe' => '',
            'T013_Tipo' => '1', 'T013_D006_Id' => '12', 'T013_D024_Id' => '55',
        )))
        ->quando('fx_itens_ja', array())
        ->quando('fx_os_outra', array());
}

$itemOc = array(
    'T225_Id' => '81', 'T225A_Id' => '5', 'T224_Id' => '500', 'T224_C004_Id' => '3', 'T225_D009_Id' => '40',
    'D001_Codigo_Produto' => 'ABC', 'D083_Codigo_Produto_Fornecedor' => 'F1', 'D001_Descricao_Produto' => 'Parafuso',
    'T225A_Quantidade_Recebida' => '2', 'T225_Valor_Preco_Unitario' => '10.50', 'D005_Classificacao_Fiscal' => '1234',
);

[$status] = pedirJson('est', 'notasrecebidas', 'filha/oc/900', permissoes: array(), banco: bancoNota());
exigir($status === 403, 'sem a C029 21: ' . $status);

[$status, $lista, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900', permissoes: array(21, 189), banco: bancoNota());
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('O.C.', 'Quantidade', 'Quant Pend', 'Recebido', 'Código', 'Descrição'), 'a grade da OC: ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['comandos'], 'nome') === array('definir', 'limpar', 'alterar', 'concluir'), 'os botoes da grade aberta: ' . json_encode($lista['comandos'] ?? array()));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T224_C004_Id = 3') && str_contains($sql, "T013_Id = '900'") && str_contains($sql, 'T225_Quantidade_Pendente_3'), 'da empresa e do fornecedor da nota: ' . $sql);

[$status] = pedirJson('est', 'notasrecebidas', 'filha/oc/901/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: new BancoFalso());
exigir($status === 404, 'nota de outra empresa: ' . $status);

[, $resposta] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/concluir', post: array(), envio: true, permissoes: array(21), banco: bancoNota());
exigir(($resposta['geral'] ?? '') === Nota::SEM_PERMISSAO, 'sem a 189: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_itens_cab' => array(array('T013_Flag_Travar_Nota' => 'S', 'T013_Flag_Cancelada' => 'N', 'T013_D024_Id' => '55')),
)));
exigir(($resposta['geral'] ?? '') === Origem::FINALIZADA && $banco->passos === array(), 'finalizada nao grava: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_itens_oc' => array())));
exigir(($resposta['geral'] ?? '') === Origem::NENHUM && $banco->passos === array(), 'sem quantidade recebida: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_itens_oc' => array($itemOc))));
exigir(($resposta['ok'] ?? false) === true, 'conclui a OC: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'INSERT INTO T014 ') && str_contains($passos, "'81'") && str_contains($passos, 'T225A_Quantidade_Recebida = 0') && str_contains($passos, "T225_Flag_Autorizado = 'S'") && str_contains($passos, 'CALL T224_Gravar_Totalizacao_3(500)') && str_contains($passos, 'COMMIT') && str_contains($passos, "T162_Tabela") && str_contains($passos, "'T014'"), 'grava o item, baixa a recebida e totaliza a OC: ' . $passos);
$commit = array_search('COMMIT', $banco->passos, true);
$t162 = array_search(true, array_map(static fn (string $passo): bool => str_contains($passo, 'INSERT INTO T162'), $banco->passos), true);
exigir($commit !== false && $t162 !== false && $t162 > $commit, 'a T162 fica depois do COMMIT');

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_itens_oc' => static fn (): bool => false)));
exigir(($resposta['geral'] ?? '') === Nota::LEITURA && $banco->passos === array(), 'consulta recusada nao vira nenhum item: ' . json_encode($resposta));

$comChave = bancoNota(array(
    'fx_itens_cab' => array(array(
        'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N', 'T013_Chave_Acesso_Nfe' => '351234',
        'T013_Tipo' => '1', 'T013_D006_Id' => '12', 'T013_D024_Id' => '55',
    )),
    'fx_itens_ja' => array(array('T014_Id' => '70', 'T014_Quantidade' => '2')),
    'fx_itens_oc' => array($itemOc),
));
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: $comChave);
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'T014_T225_Id = \'81\'') && !str_contains($passos, 'INSERT INTO T014 '), 'XML associa o item que ja esta na nota: ' . $passos);

$falha = bancoNota(array('fx_itens_oc' => array($itemOc)));
$falha->recusar = array('INSERT INTO T014');
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: $falha);
exigir(($resposta['ok'] ?? true) === false && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'o erro desfaz a OC: ' . json_encode($banco->passos));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/definir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_definir_oc' => array(array('T225_Id' => '81', 'T225A_Id' => '')),
)));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T225A') && str_contains($passos, 'T225_Quantidade_Pendente_3'), 'definir copia o saldo: ' . $passos);

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/limpar', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_limpar_oc' => array(array('T225A_Id' => '5')),
)));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'T225A_Quantidade_Recebida = 0'), 'limpar zera: ' . implode("\n", $banco->passos));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/alterar', post: array('item' => '81', 'quantidade' => '9'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_alterar_oc' => array(array('T225_Id' => '81', 'T225_D009_Id' => '40', 'T225A_Id' => '5', 'T225_Quantidade_Pendente' => '1')),
)));
exigir(($resposta['geral'] ?? '') === Origem::SALDO_OC && str_contains(implode("\n", $banco->passos), 'T225A_Quantidade_Recebida = 0') && !in_array('COMMIT', $banco->passos, true), 'acima do saldo zera e recusa: ' . json_encode($resposta) . implode("\n", $banco->passos));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/alterar', post: array('item' => '81', 'quantidade' => '1'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_alterar_oc' => array(array('T225_Id' => '81', 'T225_D009_Id' => '', 'T225A_Id' => '5', 'T225_Quantidade_Pendente' => '4')),
)));
exigir(($resposta['geral'] ?? '') === Origem::NAO_CADASTRADO && $banco->passos === array(), 'item sem produto: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/oc/900/comando/alterar', post: array('item' => '81', 'quantidade' => '1,5'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_alterar_oc' => array(array('T225_Id' => '81', 'T225_D009_Id' => '40', 'T225A_Id' => '5', 'T225_Quantidade_Pendente' => '4')),
)));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "'1.5'"), 'grava a quantidade na T225A: ' . implode("\n", $banco->passos));

$itemOs = array(
    'T129_Id' => '9', 'T128_Id' => '4', 'T128_C004_Id' => '3', 'T129_D009_Id' => '40',
    'D001_Codigo_Produto' => 'SRV', 'D083_Codigo_Produto_Fornecedor' => '', 'D001_Descricao_Produto' => 'Revisao',
    'T129_Quantidade_Recebida' => '1', 'T129_Valor_Custo_Unitario' => '80', 'T129_Aliquota_IPI' => '0',
    'T129_Aliquota_ICMS' => '0', 'D005_Classificacao_Fiscal' => '9999',
);
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/os/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_os_outra' => array(array('T129_Id' => '3')),
)));
exigir(($resposta['geral'] ?? '') === Origem::OUTRA_EMPRESA && $banco->passos === array(), 'OS de outra empresa: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/os/900/comando/concluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_itens_os' => array($itemOs))));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'T014_T129_Id') && str_contains($passos, 'T129_Quantidade_Recebida = 0') && str_contains($passos, "CALL T014_Gravar_Totalizacao('1')") && str_contains($passos, "CALL T128_Gravar_Totalizacao('4')"), 'conclui a OS: ' . $passos);

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/os/900/comando/definir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_definir_os' => array(array('T129_Id' => '9')),
)));
exigir(str_contains(implode("\n", $banco->passos), 'T129_Quantidade_Pendente_3'), 'definir a OS copia o saldo: ' . implode("\n", $banco->passos));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/notas/900/comando/incluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_itens_nf' => array())));
exigir(($resposta['geral'] ?? '') === Origem::NENHUM_NF, 'nota sem marca: ' . json_encode($resposta));

$itemNf = array(
    'T008_Id' => '15', 'T008_D009_Id' => '40', 'T008_C004_Id' => '3', 'T008_D005_Id' => '2', 'T086_Quantidade' => '3',
    'T008_Valor_Preco_Unitario' => '5', 'T008_Valor_Despesas_Unitario' => '0', 'T008_Aliquota_IPI' => '0',
    'T008_Percentual_Reducao_IPI' => '0', 'T008_Aliquota_ICMS' => '18', 'T008_Percentual_Reducao_ICMS' => '0',
    'T008_Descricao_Produto' => 'Porca', 'T008_Codigo_Produto' => 'P1', 'T008_Classificacao_Fiscal' => '4321',
);
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/notas/900/comando/incluir', post: array(), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_itens_nf' => array($itemNf))));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'T014_T008_Id') && str_contains($passos, "'15'") && str_contains($passos, 'DELETE FROM T086') && str_contains($passos, "CALL T014_Gravar_Totalizacao('1')"), 'inclui o item da outra nota: ' . $passos);

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/notas/900/comando/alterar', post: array('item' => '15', 'quantidade' => '8'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_alterar_nf' => array(array('T008_Id' => '15', 'T008_D009_Id' => '40', 'T008_C004_Id' => '3', 'T086_Id' => '3', 'T008_Quantidade' => '1')),
)));
exigir(($resposta['geral'] ?? '') === Origem::SALDO_NF && str_contains(implode("\n", $banco->passos), "T086_Quantidade = 0 "), 'acima do saldo da nota de origem: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/notas/900/comando/alterar', post: array('item' => '15', 'quantidade' => '0'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_alterar_nf' => array(array('T008_Id' => '15', 'T008_D009_Id' => '40', 'T008_C004_Id' => '3', 'T086_Id' => '3', 'T008_Quantidade' => '4')),
)));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'DELETE FROM T086'), 'quantidade zero apaga a marca: ' . implode("\n", $banco->passos));

$item = array('T014_Id' => '81', 'T014_T225_Id' => '81', 'T014_T013_Id' => '900', 'T014_Quantidade' => '2', 'T014_Codigo_Produto' => 'ABC', 'T014_Descricao_Produto' => 'Parafuso', 'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N');
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/associar', post: array('chave' => '81', 'D009_Id' => '40'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_associar' => array(array('T013_Flag_Travar_Nota' => 'S')),
)));
exigir(($resposta['geral'] ?? '') === Origem::PRODUTO_FINALIZADA, 'nota finalizada nao troca o produto: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/associar', post: array('chave' => '81', 'D009_Id' => '40'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_associar' => array($item),
    'fx_produto' => array(array('D009_Id' => '40')),
)));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "T014_D009_Id = '40'") && str_contains(implode("\n", $banco->passos), 'T014_Codigo_Produto_Fornecedor = T014_Codigo_Produto'), 'associa o produto: ' . implode("\n", $banco->passos));

$associarCom = static fn (array $post, array $marcas, array $config = array()): array => pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/associar',
    post: array('chave' => '81', 'D009_Id' => '40') + $post, envio: true, permissoes: array(21, 189),
    banco: bancoNota($marcas + array('fx_associar_t008' => array(), 'fx_associar_oc' => array(), 'fx_associar' => array($item), 'fx_produto' => array(array('D009_Id' => '40')))), hardness: array('C031' => $config));
$t008 = array('T014_T008_Id' => '0', 'T014_Quantidade' => '2', 'recebido' => '10.00', 'emitido' => '10.05', 'saldo' => '2');
foreach (array(array(array(), true, ''), array(array('emitido' => '10.06'), false, 'R$ 0,05'), array(array('saldo' => '1'), false, 'Saldo disponível: 1,00'), array(array('T014_T008_Id' => '9'), false, Origem::JA_VINCULADO)) as [$sobre, $aceita, $frase]) {
    [, $resposta, $banco] = $associarCom(array('T008_Id' => '15'), array('fx_associar_t008' => array($sobre + $t008)));
    exigir(($resposta['ok'] ?? null) === $aceita && str_contains($resposta['geral'] ?? '', $frase) && ($aceita || $banco->passos === array()), 'a nota emitida limita preco e saldo (EST004.php:4797): ' . json_encode($resposta));
}
$oc = array('T225_Id' => '81', 'T225_D006_Id' => '33', 'pendente' => '2');
[, $resposta, $banco] = $associarCom(array('T225_Id' => '81'), array('fx_associar_oc' => array($oc)), array('associarCfopOcParaNf' => 'S'));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T014_Flag_Divergencia = 'S'") && str_contains($passos, "T014_D006_Id = '33'") && str_contains($passos, "T225_Quantidade_Recebida = '2'") && str_contains($passos, 'COMMIT'), 'liga o item lancado a OC (grid_func-ajax.php:445): ' . $passos);
[, $resposta, $banco] = $associarCom(array('T225_Id' => '81'), array('fx_associar_oc' => array(array('pendente' => '1') + $oc)));
exigir(str_contains($resposta['geral'] ?? '', 'NF: 2 OC: 1') && $banco->passos === array(), 'acima do saldo da OC nao liga: ' . json_encode($resposta));
[, $resposta, $banco] = $associarCom(array('T225_Id' => '81'), array('fx_associar_oc' => array(array('pendente' => '1') + $oc)), array('vincularProdutoNFRecebidaOCQtdDiferentes' => 'S'));
exigir(($resposta['ok'] ?? false) === true && !str_contains(implode("\n", $banco->passos), 'T014_D006_Id'), 'a chave aceita a diferenca e a CFOP fica: ' . json_encode($banco->passos));
[, $resposta, $banco] = $associarCom(array('T225_Id' => '99'), array());
exigir(($resposta['geral'] ?? '') === Origem::OC_AUSENTE && $banco->passos === array(), 'OC de outro produto, fornecedor ou empresa: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/duplicar', post: array('chave' => '81'), envio: true, permissoes: array(21, 189), banco: bancoNota(array(
    'fx_duplicar' => array($item),
)));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T014 ') && str_contains($passos, 'T014_Id_Duplicado') && !str_contains($passos, 'T014_T225_Id'), 'duplica sem a OC: ' . $passos);

[, $resposta] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/desvincular', post: array('chave' => '81', 'T225_Id' => '81'), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_desvincular' => array())));
exigir(($resposta['geral'] ?? '') === Origem::NAO_DESVINCULOU, 'item de outra nota: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/desvincular', post: array('chave' => '81', 'T225_Id' => '81'), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_desvincular' => array($item))));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'T014_T225_Id = 0') && str_contains($passos, 'T225_Quantidade_Recebida = 0'), 'desvincula a OC: ' . $passos);

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/produtos/900/comando/desvincularProduto', post: array('chave' => '81'), envio: true, permissoes: array(21, 189), banco: bancoNota(array('fx_desvincular_produto' => array($item))));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'T014_D009_Id = 0') && str_contains(implode("\n", $banco->passos), 'T014_T008_Id = 0'), 'desvincula o produto: ' . implode("\n", $banco->passos));

echo "ok\n";
