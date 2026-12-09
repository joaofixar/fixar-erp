<?php

// A tela fis/icms (legado fis002): as alíquotas de cada UF, por empresa, em três listas e uma aba
// para fis/icmstransporte. A linha da UF já existe: altera pela ficha e pela célula, não inclui.

use Fx\Prog\Fis\Icms\Regras;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'icms', permissoes: array());
exigir($status === 403, 'sem a C029 43 a tela recusa');

[$status, $lista, $banco] = pedirJson('fis', 'icms', permissoes: array(43));
exigir(($lista['edicao'] ?? '') === 'ficha', 'o ICMS edita em ficha: as secoes');
$sql = $banco->ultima('SELECT D053_Id');
exigir($status === 200 && str_contains($sql, "D053_C004_Id = '3'") && str_contains($sql, 'ORDER BY D018_UF'), 'a lista so mostra a empresa atual, pela UF: ' . $sql);
exigir(($lista['incluir']['permitido'] ?? null) === false, 'a lista nao inclui: ' . json_encode($lista['incluir'] ?? null));
exigir(array_column($lista['abas'], 'id') === array('', 'compras', 'importacao', 'transporte') && end($lista['abas'])['rota'] === '/fx/fis/icmstransporte/', 'as abas levam o transporte para a outra tela: ' . json_encode($lista['abas']));
$editaveis = array_column(array_filter($lista['colunas'], static fn (array $coluna): bool => isset($coluna['editavel'])), 'editavel', 'id');
exigir(count($editaveis) === 11 && $editaveis['D053_Flag_ST']['tipo'] === 'escolha' && $editaveis['D053_Percentual_FCP']['todos'] === false, 'as onze colunas editam mesmo sem incluir: ' . json_encode($editaveis));

foreach (array('compras' => 7, 'importacao' => 6) as $aba => $quantas) {
    [$status, $daAba] = pedirJson('fis', 'icms', 'lista/' . $aba, permissoes: array(43));
    $editam = array_filter($daAba['colunas'] ?? array(), static fn (array $coluna): bool => isset($coluna['editavel']));
    exigir($status === 200 && count($editam) === $quantas, "a aba {$aba} edita {$quantas} colunas: " . count($editam));
}
[$status] = pedirJson('fis', 'icms', 'lista/transporte', permissoes: array(43));
exigir($status === 404, 'a lista do transporte e da outra tela');

// A ficha: os campos das três listas e os do legado, em seções; a UF não muda.
[$status, $nova] = pedirJson('fis', 'icms', 'form', permissoes: array(43));
$campos = array_column($nova['campos'] ?? array(), null, 'id');
exigir($status === 200 && count($campos) === 29 && array_column($nova['secoes'] ?? array(), 'rotulo') === array('Venda', 'Compra', 'Importação'), 'a ficha leva 29 campos em tres secoes: ' . json_encode(array_keys($campos)));
exigir(($campos['D053_D018_Id']['somenteLeitura'] ?? null) === true, 'a UF nao muda');
exigir(($nova['gravar']['permitido'] ?? null) === false, 'a ficha nova nao grava: ' . json_encode($nova['gravar'] ?? null));

$daEmpresa = static fn (string $empresa): BancoFalso => (new BancoFalso())->quando('D053_C004_Id AS empresa', array(array('empresa' => $empresa)));
[, $resposta, $banco] = pedirJson('fis', 'icms', 'form', post: array('D053_Aliquota_ICMS_1' => '18,00', 'D053_Observacao' => 'x'), envio: true, permissoes: array(43), banco: $daEmpresa('3'));
exigir(($resposta['ok'] ?? null) === false && !str_contains(implode(' ', $banco->passos), 'INSERT'), 'nao inclui: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('fis', 'icms', 'celula', post: array('chave' => '7', 'campo' => 'D053_Flag_ST', 'valor' => 'S'), envio: true, permissoes: array(43), banco: $daEmpresa('3'));
exigir(($resposta['ok'] ?? null) === true && str_contains(implode(' ', $banco->passos), "UPDATE D053 SET D053_Flag_ST = 'S'"), 'a celula altera a linha da empresa: ' . json_encode($resposta) . implode(' | ', $banco->passos));
[, $resposta, $banco] = pedirJson('fis', 'icms', 'celula', post: array('chave' => '7', 'campo' => 'D053_Flag_ST', 'valor' => 'S'), envio: true, permissoes: array(43), banco: $daEmpresa('5'));
exigir(($resposta['ok'] ?? null) === false && ($banco->passos[0] ?? '') === '', 'a linha de outra empresa nao grava: ' . json_encode($resposta));

[$status] = pedirJson('fis', 'icms', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(43));
exigir($status === 404, 'a tela nao exclui');
exigir(Regras::NAO_INCLUI !== '', 'o motivo de nao incluir');
echo "ok\n";
