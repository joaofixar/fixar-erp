<?php

// A tela fis/icmstransporte (a aba ICMS Transporte do legado fis002): as alíquotas por par de UFs,
// por empresa. Inclui e altera; não exclui.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'icmstransporte', permissoes: array());
exigir($status === 403, 'sem a C029 43 a tela recusa');

[$status, $lista, $banco] = pedirJson('fis', 'icmstransporte', permissoes: array(43));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('UF_Origem', 'UF_Destino', 'D196_Aliquota_ICMS_Interno', 'D196_Aliquota_ICMS_Inter_Estadual'), 'a lista leva as colunas: ' . json_encode(array_column($lista['colunas'], 'id')));
exigir(str_contains($banco->ultima('SELECT D196_Id'), "D196_C004_Id = '3'"), 'a lista so mostra a empresa atual');
$editaveis = array_column(array_filter($lista['colunas'], static fn (array $coluna): bool => isset($coluna['editavel'])), 'editavel', 'id');
exigir(array_keys($editaveis) === array('D196_Aliquota_ICMS_Interno', 'D196_Aliquota_ICMS_Inter_Estadual') && $editaveis['D196_Aliquota_ICMS_Interno']['todos'] === true, 'as aliquotas editam na celula e todas: ' . json_encode($editaveis));

[, , $banco] = pedirJson('fis', 'icmstransporte', query: 'Origem.D018_UF=PR', permissoes: array(43));
exigir(str_contains($banco->ultima('SELECT D196_Id'), 'Origem.D018_UF'), 'o filtro pela UF de origem chega na consulta: ' . $banco->ultima('SELECT D196_Id'));
[$status, $ficha] = pedirJson('fis', 'icmstransporte', 'form', permissoes: array(43));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D196_D018_Id_Origem', 'D196_D018_Id_Destino', 'D196_Aliquota_ICMS_Interno', 'D196_Aliquota_ICMS_Inter_Estadual'), 'a ficha leva os campos');

$incluir = array('D196_D018_Id_Origem' => '16', 'D196_D018_Id_Destino' => '24', 'D196_Aliquota_ICMS_Interno' => '12,00', 'D196_Aliquota_ICMS_Inter_Estadual' => '7,00');
[$status, $resposta, $banco] = pedirJson('fis', 'icmstransporte', 'form', post: $incluir, envio: true, permissoes: array(43), banco: new BancoFalso(array(), '9'));
exigir($status === 200 && ($resposta['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D196 '), 'a ficha grava na D196: ' . json_encode($resposta));
exigir(in_array("UPDATE D196 SET D196_C004_Id = '3' WHERE D196_Id = '9'", $banco->passos, true), 'o incluido fica com a empresa atual: ' . implode("\n", $banco->passos));

// Registro de outra empresa: não grava nem pela ficha nem pela célula.
$deOutra = static fn (): BancoFalso => (new BancoFalso())->quando('D196_C004_Id AS empresa', array(array('empresa' => '5')));
[, $recusa, $banco] = pedirJson('fis', 'icmstransporte', 'form', query: 'acaoId=4', post: $incluir, envio: true, permissoes: array(43), banco: $deOutra());
exigir(($recusa['ok'] ?? null) !== true && ($banco->passos[0] ?? '') === '', 'nao altera transporte de outra empresa: ' . json_encode($recusa));
[, $recusa, $banco] = pedirJson('fis', 'icmstransporte', 'celula', post: array('chave' => '4', 'campo' => 'D196_Aliquota_ICMS_Interno', 'valor' => '1,00'), envio: true, permissoes: array(43), banco: $deOutra());
exigir(($recusa['ok'] ?? null) === false && ($banco->passos[0] ?? '') === '', 'a celula de outra empresa nao grava: ' . json_encode($recusa));

[$status] = pedirJson('fis', 'icmstransporte', 'comando/excluir', post: array('chave' => '4', 'confirmado' => 'S'), envio: true, permissoes: array(43));
exigir($status === 404, 'a tela nao exclui');
echo "ok\n";
