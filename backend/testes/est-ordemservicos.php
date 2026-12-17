<?php

// Ticket 31: serviços da OC (est/ordemservicos), materiais e processos. A cópia D135 fica no
// est-ordemprodutos.php, no incluir do produto.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Ordemservicos\Regras as DosServicos;

// A OC 500 é da empresa 3. A resposta de base diz que o registro existe; o que muda vem em $antes.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(
    array_keys($antes),
    static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]),
    new BancoFalso(array(array('existe' => '1'))),
)->quando('SELECT T230_D112_Id, T230_T224_Id FROM T230', array(array('T230_D112_Id' => '4', 'T230_T224_Id' => '500')));

$cadastro = array(
    'FROM D112 WHERE D112_Id = 4' => array(array(
        'D112_Titulo' => 'REVISAO', 'D112_Descricao' => 'Revisao geral', 'D112_Tempo_Estimado' => '01:30:00',
        'D112_Valor_Unitario' => '150', 'D112_D110_Id' => '2',
    )),
    'D113_D112_Id' => array(array('D113_Titulo' => 'Desmontar', 'D113_Descricao' => 'Abrir')),
    'D114_D112_Id' => array(array('D114_D037_Id' => '1', 'D114_D009_Id' => '900', 'D114_Quantidade' => '2')),
);

// A ficha da OC leva os produtos e, ao lado, os serviços.
[$status, $ficha] = pedirJson('est', 'ordens', 'form', 'acaoId=500', permissoes: array(171), banco: $banco());
$filhas = array();
foreach ($ficha['filhas'] ?? array() as $filha) {
    $filhas[$filha['id'] ?? ''] = $filha;
}
exigir($status === 200 && ($filhas['produtos']['rota'] ?? '') === '/fx/est/ordens/filha/produtos/500/', 'os produtos continuam: ' . json_encode($ficha['filhas'] ?? $ficha));
exigir(($filhas['servicos']['rota'] ?? '') === '/fx/est/ordens/filha/servicos/500/' && ($filhas['servicos']['edicao'] ?? '') === 'aoLado', 'os servicos ao lado: ' . json_encode($filhas));

// A lista: serviços da OC e da empresa, valor editável (est016grid03, grid.php:724-761).
[$status, $lista, $b] = pedirJson('est', 'ordens', 'filha/servicos/500', permissoes: array(171), banco: $banco());
exigir($status === 200, 'os servicos abrem: ' . $status . ' ' . json_encode($lista));
$sql = $b->ultima('LIMIT');
exigir(str_contains($sql, 'T230_T224_Id') && str_contains($sql, "'500'") && str_contains($sql, 'T224_C004_Id = 3'), 'da OC e da empresa: ' . $sql);
$rotulos = array_column($lista['colunas'], 'rotulo');
foreach (array('OS', 'Serviço', 'Tipo', 'Produto', 'Valor', 'Tempo Estimado', 'Status') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'coluna ' . $rotulo . ': ' . json_encode($rotulos));
}
exigir(array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id') === array('T230_Valor_Unitario'), 'o valor se edita: ' . json_encode($lista['colunas']));
[$status] = pedirJson('est', 'ordens', 'filha/servicos/500', permissoes: array(), banco: $banco());
exigir($status === 403, 'sem a C029 171: ' . $status);

// Escolher o serviço preenche o resto (est016/form_func-ajax.php:434-461).
[, $calculo] = pedirJson('est', 'ordens', 'filha/servicos/500/form/calcular', post: array('campo' => 'T230_D112_Id', 'T230_D112_Id' => '4'), envio: true, permissoes: array(171), banco: $banco($cadastro));
exigir(($calculo['valores'] ?? array()) === array(
    'T230_Titulo' => 'REVISAO', 'T230_Descricao' => 'Revisao geral', 'T230_Tempo_Estimado' => '01:30:00',
    'T230_Valor_Unitario' => '150,00', 'T230_D110_Id' => '2',
), 'o servico preenche: ' . json_encode($calculo));

// Incluir (EST016::insereServico, EST016.php:1086-1117): na OC da rota, com processos, materiais e total.
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/form', post: array('T230_Titulo' => 'REVISAO', 'T230_Valor_Unitario' => '150,00', 'T230_D112_Id' => '4'), envio: true, permissoes: array(171), banco: $banco($cadastro));
exigir(($resposta['ok'] ?? false) === true, 'inclui o servico: ' . json_encode($resposta));
exigir(str_starts_with($b->passos[0] ?? '', 'INSERT INTO T230 ') && str_contains($b->passos[0], "'500'"), 'na OC da rota: ' . ($b->passos[0] ?? ''));
foreach (array(
    'UPDATE T230 SET T230_Valor_Total = (T230_Valor_Unitario*T230_Quantidade) WHERE T230_Id = 1',
    "INSERT INTO T148 (T148_T230_Id, T148_Titulo, T148_Descricao) VALUES ('1', 'Desmontar', 'Abrir')",
    "INSERT INTO T149 (T149_D037_Id, T149_D009_Id, T149_T230_Id, T149_Quantidade) VALUES ('1', '900', '1', '2')",
    "CALL T224_Gravar_Totalizacao_3('500')",
) as $trecho) {
    exigir(in_array($trecho, $b->passos, true), 'depois de incluir sem ' . $trecho . ': ' . json_encode($b->passos));
}
[, $resposta] = pedirJson('est', 'ordens', 'filha/servicos/500/form', post: array('T230_Titulo' => ''), envio: true, permissoes: array(171), banco: $banco());
exigir(isset($resposta['erros']['T230_Titulo']), 'servico sem titulo: ' . json_encode($resposta));

// O valor na célula grava e totaliza de novo, sem copiar o cadastro outra vez.
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/celula', post: array('chave' => '9', 'campo' => 'T230_Valor_Unitario', 'valor' => '80,00'), envio: true, permissoes: array(171), banco: $banco());
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'T230_Valor_Unitario') && in_array("CALL T224_Gravar_Totalizacao_3('500')", $b->passos, true) && !str_contains($passos, 'INSERT INTO T148'), 'a celula grava e totaliza: ' . json_encode($resposta) . ' ' . $passos);

// Excluir (EST016::excluirServico, EST016.php:961-1008). Faturada não. No mais, filhos primeiro.
[, $resposta] = pedirJson('est', 'ordens', 'filha/servicos/500/comando/excluir', post: array('chave' => '9', 'confirmado' => 'S'), envio: true, permissoes: array(171), banco: $banco(array(
    'SELECT T224_Flag_Status FROM T230' => array(array('T224_Flag_Status' => '1')),
)));
exigir(($resposta['geral'] ?? '') === DosServicos::FATURADA, 'faturada recusa: ' . json_encode($resposta));
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/comando/excluir', post: array('chave' => '9', 'confirmado' => 'S'), envio: true, permissoes: array(171), banco: $banco(array(
    'SELECT * FROM T230 WHERE' => array(array('T230_Id' => '9', 'T230_T224_Id' => '500')),
    'INFORMATION_SCHEMA.COLUMNS' => array(
        array('TABLE_NAME' => 'T148', 'COLUMN_NAME' => 'T148_T230_Id', 'TABLE_COMMENT' => 'Processos'),
        array('TABLE_NAME' => 'T149', 'COLUMN_NAME' => 'T149_T230_Id', 'TABLE_COMMENT' => 'Materiais'),
        array('TABLE_NAME' => 'T231', 'COLUMN_NAME' => 'T231_T230_Id', 'TABLE_COMMENT' => 'Veículos'),
    ),
)));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true, 'exclui: ' . json_encode($resposta) . ' ' . $passos);
exigir(str_contains($passos, 'DELETE FROM T148 WHERE T148_T230_Id = 9') && str_contains($passos, 'DELETE FROM T149 WHERE T149_T230_Id = 9') && str_contains($passos, 'DELETE FROM T231 WHERE T231_T230_Id = 9') && str_contains($passos, 'DELETE FROM T230 WHERE T230_Id = 9') && str_contains($passos, "CALL T224_Gravar_Totalizacao_3('500')"), 'filhos, servico e total: ' . $passos);
exigir(strpos($passos, 'DELETE FROM T148') < strpos($passos, 'DELETE FROM T230 WHERE') && strpos($passos, 'DELETE FROM T231') < strpos($passos, 'DELETE FROM T230 WHERE'), 'os filhos saem antes do servico: ' . $passos);

// O serviço leva materiais e processos (est016grid04 e est016grid05).
[$status, $servico] = pedirJson('est', 'ordens', 'filha/servicos/500/form', 'acaoId=9', permissoes: array(171), banco: $banco());
$doServico = array();
foreach ($servico['filhas'] ?? array() as $filha) {
    $doServico[$filha['id'] ?? ''] = $filha['rota'] ?? '';
}
exigir($status === 200 && $doServico === array(
    'materiais' => '/fx/est/ordens/filha/servicos/500/filha/materiais/9/',
    'processos' => '/fx/est/ordens/filha/servicos/500/filha/processos/9/',
), 'as filhas do servico: ' . json_encode($servico['filhas'] ?? $servico));

[$status, $lista, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/materiais/9', permissoes: array(171), banco: $banco());
exigir($status === 200, 'os materiais abrem: ' . $status . ' ' . json_encode($lista));
$sql = $b->ultima('LIMIT');
exigir(str_contains($sql, 'T149_T230_Id') && str_contains($sql, "'9'") && str_contains($sql, 'T224_C004_Id = 3'), 'materiais do servico e da empresa: ' . $sql);
exigir(in_array('T149_Quantidade', array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id'), true), 'a quantidade se edita: ' . json_encode($lista['colunas']));
$material = array('T149_D009_Id' => '900', 'T149_Quantidade' => '2,00', 'T149_D037_Id' => '1', 'T149_T230_Id' => '99');
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/materiais/9/form', post: $material, envio: true, permissoes: array(171), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0] ?? '', "'9'") && !str_contains($b->passos[0] ?? '', "'99'"), 'o material grava no servico da rota: ' . json_encode($b->passos));
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/materiais/9/celula', post: array('chave' => '3', 'campo' => 'T149_Quantidade', 'valor' => '4'), envio: true, permissoes: array(171), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'T149_Quantidade'), 'edita a quantidade: ' . json_encode($resposta));
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/materiais/9/comando/excluir', post: array('chave' => '3', 'confirmado' => 'S'), envio: true, permissoes: array(171), banco: $banco(array(
    'SELECT * FROM T149 WHERE' => array(array('T149_Id' => '3', 'T149_T230_Id' => '9')),
)));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'DELETE FROM T149'), 'exclui o material: ' . json_encode($resposta) . ' ' . json_encode($b->passos));
[$status] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/materiais/82', permissoes: array(171), banco: $banco(array('T230_Id = 82' => array())));
exigir($status === 404, 'servico de fora: ' . $status);

[$status, $lista, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/processos/9', permissoes: array(171), banco: $banco());
exigir($status === 200 && str_contains($b->ultima('LIMIT'), 'T148_T230_Id') && str_contains($b->ultima('LIMIT'), "'9'") && str_contains($b->ultima('LIMIT'), 'T224_C004_Id = 3'), 'os processos do servico: ' . $status . ' ' . $b->ultima('LIMIT'));
$editaveis = array_column(array_filter($lista['colunas'], static fn (array $c): bool => !empty($c['editavel'])), 'id');
exigir(in_array('T148_Titulo', $editaveis, true) && in_array('T148_Descricao', $editaveis, true), 'titulo e descricao se editam: ' . json_encode($editaveis));
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/processos/9/form', post: array('T148_Titulo' => 'Desmontar', 'T148_Descricao' => 'Abrir', 'T148_T230_Id' => '99'), envio: true, permissoes: array(171), banco: $banco());
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0] ?? '', "'9'") && !str_contains($b->passos[0] ?? '', "'99'"), 'o processo grava no servico da rota: ' . json_encode($b->passos));
[, $resposta] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/processos/9/form', post: array('T148_Titulo' => ''), envio: true, permissoes: array(171), banco: $banco());
exigir(isset($resposta['erros']['T148_Titulo']), 'processo sem titulo: ' . json_encode($resposta));
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/servicos/500/filha/processos/9/comando/excluir', post: array('chave' => '8', 'confirmado' => 'S'), envio: true, permissoes: array(171), banco: $banco(array(
    'SELECT * FROM T148 WHERE' => array(array('T148_Id' => '8', 'T148_T230_Id' => '9')),
)));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'DELETE FROM T148'), 'exclui o processo: ' . json_encode($resposta));

echo "ok\n";
