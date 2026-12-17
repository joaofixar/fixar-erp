<?php

// Ticket 19, parte 2: dividir a cotação (comando da seleção dos produtos) e trocar a empresa (comando
// da ficha), com o produto, o CFOP e as alíquotas da empresa nova.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Cotacaoprodutos\Itens;
use Fx\Prog\Est\Cotacoes\Empresas;

// A cotação 700 (fornecedor 55) é da empresa 3, com os itens 81 e 82; a empresa 4 tem o produto 1900.
$doItem = array('T219_Id' => '81', 'T219_D009_Id' => '1900', 'T219_D006_Id' => '1102', 'T219_Flag_Origem_Produto' => '0', 'T218_Id' => '701',
    'T218_D024_Id' => '55', 'T218_C004_Id' => '4', 'T218_Flag_Calcular_IPI' => 'S', 'T218_Flag_Calcular_ICMS' => 'S', 'T218_Flag_Calcular_ST' => 'S',
    'D018_UF' => 'SP', 'D053_Aliquota_ICMS_Compra' => '12', 'D001_Codigo_Produto' => 'P10');
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1')), '701'))
    ->quando('FROM C004 WHERE C004_Flag_Ativo', array(array('C004_Id' => '3', 'C004_Nome_Empresa' => 'MATRIZ'), array('C004_Id' => '4', 'C004_Nome_Empresa' => 'FILIAL')))
    ->quando('SELECT * FROM T218 WHERE T218_Id = 700', array(array('T218_Id' => '700', 'T218_C004_Id' => '3', 'T218_D024_Id' => '55', 'T218_Observacao' => null, 'T218_Grupo' => "9'0")))
    ->quando('SELECT T219_Id FROM T219 WHERE T219_T218_Id = 700 AND T219_Id IN', array(array('T219_Id' => '81')))
    ->quando('SELECT T219_Id FROM T219 WHERE T219_T218_Id = 700', array(array('T219_Id' => '81'), array('T219_Id' => '82')))
    ->quando('FROM T225', array())
    ->quando('SELECT T218_D024_Id FROM T218', array(array('T218_D024_Id' => '55')))
    ->quando('Nova.D009_Id FROM T219', array(array('T219_Codigo_Produto' => 'P10', 'D009_Id' => '1900')))
    ->quando('Nova.D009_Id FROM T222', array(array('T222_Id' => '30', 'D009_Id' => '1950')))
    ->quando('FROM D145', array(array('D145_Id' => '1', 'D145_D006_Id' => '1102', 'qtdeRegras' => '1', 'D145_Dentro_Fora_Estado' => 'D')))
    ->quando('WHERE D024_Id=55', array(array('D018_Id' => '10', 'C004_D018_Id' => '10', 'D024_Flag_Contribuinte' => '1', 'D024_D006_Id' => '0')))
    ->quando('AND T218_C004_Id = 4', array($doItem))
    ->quando('FROM D006 LEFT JOIN D059', array(array('D006_Id' => '1102', 'D059_Id' => '1', 'D059_Codigo_ST' => '00', 'D088_Codigo_ST' => '50', 'D006_Flag_Substituicao_Tributaria' => 'N')))
    ->quando('D009_IPI_compra', array(array('D005_Id' => '20', 'D005_Classificacao_Fiscal' => '73181500', 'Aliquota_IPI' => '5', 'Percentual_Reducao_IPI' => '0',
        'D149_Regras_MVA_Compra' => 'ICM SP 7', 'D149_Aliquota_PIS' => '1.65', 'D049_Origem_Mercadoria' => '0', 'D009_Origem_Mercadoria' => '')));
$dividir = static fn (array $post, ?BancoFalso $b = null, array $permissoes = array(170)): array => pedirJson('est', 'cotacoes', 'filha/produtos/700/comando/dividir', post: $post + array('chaves' => array('81'), 'empresa' => '4'), envio: true, permissoes: $permissoes, banco: $b ?? $banco());

// A lista de produtos traz o Dividir na seleção, com as empresas ativas.
[, $lista] = pedirJson('est', 'cotacoes', 'filha/produtos/700', permissoes: array(170), banco: $banco());
$comando = array_column($lista['comandos'] ?? array(), null, 'nome')['dividir'] ?? array();
exigir(($comando['onde'] ?? '') === 'selecao' && array_column($comando['campos'][0]['opcoes'] ?? array(), 'rotulo', 'valor') === array('3' => 'MATRIZ', '4' => 'FILIAL'), 'o dividir na lista: ' . json_encode($comando));

// Dividir o 81 para a empresa 4: cotação nova (cópia do cabeçalho), o item com produto e CFOP da 4, alíquotas e totais.
[, $resposta, $b] = $dividir(array());
exigir(($resposta['ok'] ?? false) === true && ($resposta['chave'] ?? '') === '701', 'divide: ' . json_encode($resposta) . ' ' . json_encode($b->passos));
$sql = implode("\n", $b->passos);
exigir(str_contains($sql, "INSERT INTO T218 (T218_C004_Id, T218_D024_Id, T218_Observacao, T218_Grupo) VALUES ('4', '55', NULL, '9\\'0')"), 'copia o cabecalho: ' . $sql);
exigir(str_contains($sql, "UPDATE T219 SET T219_T218_Id = 701, T219_Flag_Dividir = 'N', T219_C004_Id = 4, T219_D009_Id = 1900, T219_D006_Id = 1102 WHERE T219_Id = 81"), 'move o item: ' . $sql);
exigir(str_contains($sql, 'CALL T219_Gravar_Totalizacao') && str_contains($sql, "CALL T218_Gravar_Totalizacao_3('701')") && str_contains($sql, "CALL T218_Gravar_Totalizacao_3('700')") && !str_contains($sql, 'UPDATE T222'), 'aliquotas e totais das duas: ' . $sql);
exigir(str_contains($b->ultima('FROM D145'), '4') || str_contains($b->ultima('D053_C004_Id='), 'D053_C004_Id=4'), 'o CFOP e o da empresa nova: ' . $b->ultima('D053_C004_Id='));

// Recusas: sem seleção, empresa inativa, produto sem cadastro na empresa nova, item já em OC; 403 sem a C029.
[, $resposta] = $dividir(array('empresa' => '9'));
exigir(isset($resposta['erros']['empresa']), 'empresa fora das ativas: ' . json_encode($resposta));
[, $resposta, $b] = $dividir(array(), $banco(array('Nova.D009_Id FROM T219' => array(array('T219_Codigo_Produto' => 'P10', 'D009_Id' => null)))));
exigir(($resposta['geral'] ?? '') === Empresas::SEM_CADASTRO . 'P10' && !in_array('BEGIN', $b->passos, true) && !str_contains(implode("\n", $b->passos), 'INSERT'), 'sem cadastro: ' . json_encode($resposta));
[, $resposta] = $dividir(array(), $banco(array('FROM T225' => array(array('1' => '1')))));
exigir(($resposta['geral'] ?? '') === Itens::FATURADA, 'item em OC: ' . json_encode($resposta));
[$status] = $dividir(array(), null, array());
exigir($status === 403, 'dividir sem a C029: ' . $status);

// Trocar a empresa: a cotação inteira, itens e trocas, numa transação.
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $banco(array('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3' => array(array('T218_Id' => '700')))));
exigir(isset(array_column($ficha['comandos'] ?? array(), null, 'nome')['mudarEmpresa']), 'o trocar empresa na ficha');
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'comando/mudarEmpresa', post: array('chave' => '700', 'empresa' => '4'), envio: true, permissoes: array(170), banco: $banco(array('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3' => array(array('T218_Id' => '700')))));
$sql = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($sql, 'UPDATE T218 SET T218_C004_Id = 4 WHERE T218_Id = 700') && substr_count($sql, 'UPDATE T219 SET T219_C004_Id = 4, T219_D009_Id = 1900, T219_D006_Id = 1102 WHERE') === 2
    && str_contains($sql, 'UPDATE T222 SET T222_C004_Id = 4, T222_D009_Id = 1950 WHERE T222_Id = 30') && !str_contains($sql, 'INSERT INTO T218 ('), 'troca a empresa: ' . json_encode($resposta) . ' ' . $sql);

echo "ok\n";
