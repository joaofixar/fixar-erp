<?php

// A tela fis/simples (Simples Nacional, legado fis010): as faixas da T134, com as alíquotas em duas
// casas na lista, como o colunaCasasDecimais do grid.php:30-40. O legado não tem regra de gravação.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'simples', permissoes: array());
exigir($status === 403, 'sem a C029 89 a tela recusa');

[$status, $lista] = pedirJson('fis', 'simples', permissoes: array(89));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('T134_Tipo', 'T134_Faixa_Inicial', 'T134_Faixa_Final', 'T134_Aliquota', 'T134_IRPJ', 'T134_CSLL', 'T134_COFINS', 'T134_PIS', 'T134_INSS_CPP', 'T134_ICMS', 'T134_IPI', 'T134_Reducao_Base_ICMS'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('fis', 'simples', 'form', permissoes: array(89));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('T134_Faixa_Inicial', 'T134_Faixa_Final', 'T134_Aliquota', 'T134_IRPJ', 'T134_CSLL', 'T134_COFINS', 'T134_PIS', 'T134_INSS_CPP', 'T134_ICMS', 'T134_IPI', 'T134_Reducao_Base_ICMS', 'T134_Tipo'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('fis', 'simples', 'form', post: array('T134_Faixa_Inicial' => '0,00', 'T134_Faixa_Final' => '180.000,00', 'T134_Aliquota' => '4,00', 'T134_IRPJ' => '5,50', 'T134_CSLL' => '3,50', 'T134_COFINS' => '12,74', 'T134_PIS' => '2,76', 'T134_INSS_CPP' => '41,50', 'T134_ICMS' => '34,00', 'T134_IPI' => '0,00', 'T134_Reducao_Base_ICMS' => '0,00', 'T134_Tipo' => 'Anexo I'), envio: true, permissoes: array(89));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO T134 '), 'a ficha grava na T134');
exigir(str_contains($banco->passos[0], '180000.00'), 'o valor com virgula grava como numero: ' . $banco->passos[0]);

$linha = array('T134_Id' => '1', 'T134_Tipo' => 'ANEXO I', 'T134_Faixa_Inicial' => '0.00', 'T134_Faixa_Final' => '180000.00', 'T134_Aliquota' => '4.00', 'T134_IRPJ' => '5.50', 'T134_CSLL' => '3.50', 'T134_COFINS' => '12.74', 'T134_PIS' => '2.76', 'T134_INSS_CPP' => '41.50', 'T134_ICMS' => '34.00', 'T134_IPI' => '0.00', 'T134_Reducao_Base_ICMS' => '0.00');
[, $lista] = pedirJson('fis', 'simples', permissoes: array(89), banco: new BancoFalso(array($linha)));
exigir(($lista['linhas'][0]['celulas'] ?? array())[2] === '180.000,00', 'a lista mostra duas casas no formato brasileiro: ' . json_encode($lista['linhas'][0] ?? null));

// Exclui, como a coluna excluirLinha do legado (sem a linha na base, recusa em vez de 404).
[$status, $exclusao] = pedirJson('fis', 'simples', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(89));
exigir($status === 200 && ($exclusao['ok'] ?? null) === false, 'a tela exclui: ' . json_encode($exclusao));
