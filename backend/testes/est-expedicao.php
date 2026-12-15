<?php

// A expedição nova (est/expedicao, docs/adr/0036): as etapas em abas, a ficha só de consulta com
// os itens, e os comandos Separado, Conferido e Imprimir pedido.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Expedicao\Transmissao;

[$status] = pedirJson('est', 'expedicao', '', 'pagina=1', permissoes: array(14));
exigir($status === 403, 'sem a C029 20 nao le');

// As abas: Separação (1 e 2), Conferência (10), Emitir NF (3), Notas e Aguardando coleta (4,
// pela NF-e: sem e com autorização). Sem Imprimir.
$banco = new BancoFalso();
[$status, $lista] = pedirJson('est', 'expedicao', '', 'pagina=1', permissoes: array(20), banco: $banco);
exigir($status === 200 && array_column($lista['abas'], 'rotulo') === array('Separação', 'Conferência', 'Emitir NF', 'Notas', 'Aguardando coleta'), 'as etapas sem Imprimir: ' . json_encode($lista['abas'] ?? null));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T005_Flag_Status IN ('1', '2')") && str_contains($sql, 'T005_C004_Id = 3'), 'a separacao junta o 1 e o 2, da empresa: ' . $sql);
exigir(($lista['incluir']['permitido'] ?? true) === false && ($lista['semIncluir'] ?? false) === true, 'a expedicao nao inclui pedido nem mostra o Incluir');
exigir(array_column($lista['comandos'], 'nome') === array('separadoMarcados', 'imprimirMarcados'), 'a separacao tem Separado e Imprimir nos marcados');
foreach (array('conferencia' => "('10')", 'emitir' => "('3')", 'coleta' => "('4')") as $aba => $filtro) {
    $banco = new BancoFalso();
    [, $daAba] = pedirJson('est', 'expedicao', 'lista/' . $aba, 'pagina=1', permissoes: array(20), banco: $banco);
    exigir(str_contains($banco->ultima('LIMIT'), 'T005_Flag_Status IN ' . $filtro), 'a aba ' . $aba . ' filtra o status');
    $esperados = $aba === 'coleta' ? array('danfeMarcada', 'imprimirMarcados') : array('imprimirMarcados');
    exigir(array_column($daAba['comandos'] ?? array(), 'nome') === $esperados, 'os comandos da aba ' . $aba . ': ' . json_encode(array_column($daAba['comandos'] ?? array(), 'nome')));
}

$pedido = static fn (string $flag, array $mais = array()): array => array($mais + array(
    'T005_Id' => '9', 'T005_Flag_Status' => $flag, 'T005_Nome_Status' => 'X', 'T005_Valor_Total' => '60',
    'T005_Quantidade_Volumes' => '0', 'T005_Especie' => '', 'T005_Peso_Bruto' => '1.5', 'T005_Peso_Liquido' => '1.2',
    'T005_Estoque_Box' => '', 'T005_Flag_ACP' => '1', 'T005_Flag_Expedicao' => '1', 'T005_Flag_Pdv_Importado' => 'N',
    'D024_Nome_Fantasia' => 'ACME', 'D022_Nome_Empresa' => 'TRANSP', 'Vendedor' => 'ANA',
));

// A ficha: os comandos pela etapa.
foreach (array('1' => array('separado', 'imprimir'), '2' => array('separado', 'imprimir'), '10' => array('conferido', 'imprimir'), '3' => array('imprimir')) as $flag => $esperados) {
    $banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido((string) $flag))->quando('FROM T005', $pedido((string) $flag));
    [, $ficha] = pedirJson('est', 'expedicao', 'form', 'acaoId=9', permissoes: array(20), banco: $banco);
    exigir(array_column($ficha['comandos'] ?? array(), 'nome') === $esperados, 'a ficha no status ' . $flag . ': ' . json_encode(array_column($ficha['comandos'] ?? array(), 'nome')));
    exigir(($ficha['gravar']['permitido'] ?? true) === false, 'a ficha nao grava');
}
exigir(($ficha['cabecalho']['titulo'] ?? '') === 'Pedido 9 · ACME', 'o cabecalho leva o cliente');
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('10'))->quando('FROM T005', $pedido('10'));
[, $ficha] = pedirJson('est', 'expedicao', 'form', 'acaoId=9', permissoes: array(20), banco: $banco);
exigir(array_column($ficha['comandos'][0]['campos'], 'valor', 'id') === array('volumes' => '', 'especie' => '', 'pesoBruto' => '1,500', 'pesoLiquido' => '1,200'), 'o conferido traz os pesos do pedido: ' . json_encode($ficha['comandos'][0]['campos']));

// Separado: preenche a separação, a T238, e vai a 10.
$bancoSeparado = static function (string $destino = '10', array $nota = array()) use ($pedido): BancoFalso {
    return (new BancoFalso())
        ->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('2'))
        ->quando('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Pdv_Importado', array(array('T005_Flag_Status' => '2', 'T005_Nome_Status' => 'Separando', 'T005_Flag_Pdv_Importado' => 'N')))
        ->quando('FROM T007', $nota)
        ->quando('SELECT T006_Id, T006_T005_Id, T006_T066_Id', array(
            array('T006_Id' => '1', 'T006_T005_Id' => '9', 'T006_T066_Id' => '71', 'D004_Id' => '70', 'T238_Id' => null, 'T006_Quantidade_Separacao' => '4'),
            array('T006_Id' => '2', 'T006_T005_Id' => '9', 'T006_T066_Id' => '72', 'D004_Id' => '73', 'T238_Id' => '500', 'T006_Quantidade_Separacao' => '1'),
        ))
        ->quando('T006_Quantidade < T006_Quantidade_Separacao', array())
        ->quando('SELECT T005_Flag_Status FROM T005', array(array('T005_Flag_Status' => $destino)));
};
$banco = $bancoSeparado();
[, $separou] = pedirJson('est', 'expedicao', 'comando/separadoMarcados', post: array('chaves' => array('9'), 'aba' => ''), envio: true, permissoes: array(20), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($separou['ok'] ?? false) === true, 'separado anda: ' . json_encode($separou));
exigir(str_contains($sql, 'SET T006_Quantidade_Separacao = T006_Quantidade WHERE T006_T005_Id = 9'), 'todo item fica separado');
exigir(str_contains($sql, "INSERT INTO T238 (T238_T006_Id, T238_T005_Id, T238_T066_Id, T238_D004_Id, T238_Quantidade_Separacao) VALUES (1, 9, 71, 70, 4.00000)"), 'o item sem T238 ganha a linha: ' . $sql);
exigir(str_contains($sql, 'UPDATE T238 SET T238_T006_Id = 2,') && str_contains($sql, 'WHERE T238_Id = 500'), 'o item com T238 atualiza a dele');
exigir(str_contains($sql, "T005_Flag_Status = '10'") && str_contains($sql, "AND T005_Flag_Status = '2' AND NOT EXISTS") && str_contains($sql, 'Enviou para conferência') && end($banco->passos) === 'COMMIT', 'vai para a conferencia so de 2 e sem nota ativa');

// O item sem endereço de estoque (sem T066 nem depósito): NULL, nunca '' em coluna int (modo estrito).
$banco = $bancoSeparado()->quando('SELECT T006_Id, T006_T005_Id, T006_T066_Id', array(
    array('T006_Id' => '3', 'T006_T005_Id' => '9', 'T006_T066_Id' => null, 'D004_Id' => null, 'T238_Id' => null, 'T006_Quantidade_Separacao' => '1700'),
));
$sem = (new BancoFalso())
    ->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('2'))
    ->quando('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Pdv_Importado', array(array('T005_Flag_Status' => '2', 'T005_Nome_Status' => 'Separando', 'T005_Flag_Pdv_Importado' => 'N')))
    ->quando('FROM T007', array())
    ->quando('SELECT T006_Id, T006_T005_Id, T006_T066_Id', array(
        array('T006_Id' => '3', 'T006_T005_Id' => '9', 'T006_T066_Id' => null, 'D004_Id' => null, 'T238_Id' => null, 'T006_Quantidade_Separacao' => '1700'),
    ))
    ->quando('T006_Quantidade < T006_Quantidade_Separacao', array())
    ->quando('SELECT T005_Flag_Status FROM T005', array(array('T005_Flag_Status' => '10')));
pedirJson('est', 'expedicao', 'comando/separadoMarcados', post: array('chaves' => array('9'), 'aba' => ''), envio: true, permissoes: array(20), banco: $sem);
exigir(str_contains(implode("\n", $sem->passos), 'VALUES (3, 9, NULL, NULL, 1700.00000)'), 'item sem endereco vai com NULL: ' . implode("\n", $sem->passos));

$banco = $bancoSeparado('3');
pedirJson('est', 'expedicao', 'comando/separadoMarcados', post: array('chaves' => array('9'), 'aba' => ''), envio: true, permissoes: array(20), banco: $banco, hardness: array('C031' => array('desabilitarConferencia' => 'S')));
exigir(str_contains(implode("\n", $banco->passos), "T005_Flag_Status = '3'"), 'sem conferencia vai para Emitir NF');

$banco = $bancoSeparado('2');
[, $recusa] = pedirJson('est', 'expedicao', 'comando/separadoMarcados', post: array('chaves' => array('9'), 'aba' => ''), envio: true, permissoes: array(20), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'atualizado por outro usuário') && end($banco->passos) === 'ROLLBACK', 'o UPDATE que nao pegou desfaz: ' . json_encode($recusa));

$banco = $bancoSeparado('10', array(array('T007_Id' => '5')));
[, $recusa] = pedirJson('est', 'expedicao', 'comando/separado', post: array('chave' => '9'), envio: true, permissoes: array(20), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'NF-e ativa') && $banco->passos === array(), 'com NF-e ativa nao mexe: ' . json_encode($recusa));

// Conferido: confere os números, grava volumes e pesos, e vai a Emitir NF (ou coleta no cupom).
$bancoConferido = static function (string $destino = '3', array $mais = array()) use ($pedido): BancoFalso {
    return (new BancoFalso())
        ->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('10', $mais))
        ->quando('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Pdv_Importado', array(array('T005_Flag_Status' => '10', 'T005_Nome_Status' => 'Conferindo', 'T005_Flag_Pdv_Importado' => 'N')))
        ->quando('FROM T007', array())
        ->quando('SELECT T005_Flag_Status FROM T005', array(array('T005_Flag_Status' => $destino)));
};
$banco = $bancoConferido();
[, $recusa] = pedirJson('est', 'expedicao', 'comando/conferido', post: array('chave' => '9', 'volumes' => 'dois', 'pesoBruto' => 'x', 'pesoLiquido' => '1'), envio: true, permissoes: array(20), banco: $banco);
exigir(array_keys($recusa['erros'] ?? array()) === array('volumes', 'pesoBruto') && $banco->passos === array(), 'volumes e peso tem de ser numero: ' . json_encode($recusa));

$banco = $bancoConferido();
[, $conferiu] = pedirJson('est', 'expedicao', 'comando/conferido', post: array('chave' => '9', 'volumes' => '2', 'especie' => 'caixa', 'pesoBruto' => '1.234,5', 'pesoLiquido' => '1,2'), envio: true, permissoes: array(20), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($conferiu['ok'] ?? false) === true && str_contains($sql, "T005_Flag_Status = '3'") && str_contains($sql, "T005_Peso_Bruto = '1234.500'") && str_contains($sql, "T005_Peso_Liquido = '1.200'"), 'conferido grava os pesos e vai a 3: ' . $sql);
exigir(str_contains($sql, "T005_Especie = 'CAIXA'") && str_contains($sql, "T005_C007_Id_Conferiu = '7'") && str_contains($sql, 'Enviou para emissão NF'), 'quem confere e o da sessao');

$banco = $bancoConferido('4', array('T005_Flag_ACP' => '4'));
pedirJson('est', 'expedicao', 'comando/conferido', post: array('chave' => '9'), envio: true, permissoes: array(20), banco: $banco);
exigir(str_contains(implode("\n", $banco->passos), "T005_Flag_Status = '4'"), 'o cupom vai a Aguardando coleta');
exigir(str_contains(implode("\n", $banco->passos), 'T005_Quantidade_Volumes = 0,'), 'volumes vazio vai como 0, nunca vazio em coluna int');

$banco = $bancoConferido('3', array('T005_Estoque_Box' => 'B1'));
[, $recusa] = pedirJson('est', 'expedicao', 'comando/conferido', post: array('chave' => '9'), envio: true, permissoes: array(20), banco: $banco);
exigir(($recusa['geral'] ?? '') === 'Você deve limpar o box para prosseguir.', 'pedido com box nao confere');

$banco = $bancoConferido()->quando("T006_Flag_Conf_Cega = 'N'", array(array('T006_Id' => '1')));
[, $recusa] = pedirJson('est', 'expedicao', 'comando/conferido', post: array('chave' => '9'), envio: true, permissoes: array(20), banco: $banco, hardness: array('C031' => array('conferenciaCegaVendas' => 'S')));
exigir(($recusa['geral'] ?? '') === 'Existem um ou mais itens que não foram conferidos!', 'a conferencia cega ligada exige os itens');

// Pedido de outra empresa não é desta tela.
$banco = (new BancoFalso())->quando('FROM T005', array());
[, $recusa] = pedirJson('est', 'expedicao', 'comando/separadoMarcados', post: array('chaves' => array('9'), 'aba' => ''), envio: true, permissoes: array(20), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'pedido de fora nao anda');

// Gerar NF-e: na ficha do 3 com a C029 17; o servidor confere a etapa, marca e manda o navegador
// continuar pela ponte com o lote do ven012.
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('3'))->quando('FROM T005', $pedido('3'));
[, $ficha] = pedirJson('est', 'expedicao', 'form', 'acaoId=9', permissoes: array(20, 17), banco: $banco);
exigir(array_column($ficha['comandos'] ?? array(), 'nome') === array('gerarNfe', 'imprimir'), 'o 3 gera NF-e com a C029 17');
[, $daAba] = pedirJson('est', 'expedicao', 'lista/emitir', 'pagina=1', permissoes: array(20, 17), banco: new BancoFalso());
exigir(array_column($daAba['comandos'] ?? array(), 'nome') === array('gerarNfeMarcados', 'imprimirMarcados'), 'a aba Emitir NF gera NF-e com a C029 17');
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('3'));
[, $gerou] = pedirJson('est', 'expedicao', 'comando/gerarNfeMarcados', post: array('chaves' => array('9'), 'aba' => 'emitir'), envio: true, permissoes: array(20, 17), banco: $banco);
exigir(($gerou['continuar'] ?? null) === array('nome' => 'gerar-nfe-legado', 'chaves' => array('9')), 'gerar NF-e continua no navegador: ' . json_encode($gerou));
exigir(str_contains(implode(';', $banco->passos), "SET T005_Flag_Marcado = 'S' WHERE T005_C004_Id = 3 AND T005_Id IN (9)"), 'marca o pedido para o lote: ' . implode(';', $banco->passos));
[$status, $semPerfil] = pedirJson('est', 'expedicao', 'comando/gerarNfeMarcados', post: array('chaves' => array('9'), 'aba' => 'emitir'), envio: true, permissoes: array(20), banco: (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('3')));
exigir(($semPerfil['ok'] ?? true) === false && !isset($semPerfil['continuar']), 'sem a C029 17 nao gera: ' . $status . json_encode($semPerfil));
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('10'));
[, $recusa] = pedirJson('est', 'expedicao', 'comando/gerarNfe', post: array('chave' => '9'), envio: true, permissoes: array(20, 17), banco: $banco);
exigir(($recusa['geral'] ?? '') === 'Pedido 9: O pedido não está na etapa Emitir NF.' && $banco->passos === array(), 'fora do 3 nao gera');
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('10'));
[, $gerou] = pedirJson('est', 'expedicao', 'comando/gerarNfe', post: array('chave' => '9'), envio: true, permissoes: array(20, 17), banco: $banco, hardness: array('C031' => array('pedidoGerarNFEmQualquerStatus' => 'S')));
exigir(isset($gerou['continuar']), 'com pedidoGerarNFEmQualquerStatus o 10 gera');

// Notas: o pedido em 4 com a NF-e sem protocolo; a coleta, o 4 com a NF-e autorizada (ADR 0040).
$banco = new BancoFalso();
[, $notas] = pedirJson('est', 'expedicao', 'lista/notas', 'pagina=1', permissoes: array(20, 17), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T005_Flag_Status IN ('4')") && str_contains($sql, "T007_Id IS NOT NULL AND NOT (IFNULL(T007_Numero_Protocolo_Nfe, '') != '')"), 'notas: o 4 com a nota sem protocolo: ' . $sql);
exigir(str_contains($sql, 'as Situacao') && str_contains($sql, 'as Motivo'), 'notas mostram situacao e motivo');
exigir(str_contains($sql, "THEN 'Parou'") && str_contains($sql, "T007_TX_Timestamp_Envio_Sefaz, '2000-01-01') < NOW() - INTERVAL 3 MINUTE"), 'andamento sem noticia ha 3 minutos vira Parou: ' . $sql);
$situacao = array_values(array_filter($notas['colunas'] ?? array(), fn ($c) => ($c['id'] ?? '') === 'Situacao'))[0] ?? array();
exigir(($situacao['tons']['transmitindo'] ?? '') === 'andamento' && ($situacao['tons']['na fila'] ?? '') === 'andamento' && ($situacao['tons']['parou'] ?? '') === 'perigo', 'a situacao leva os tons, com andamento girando: ' . json_encode($situacao));
exigir(array_column($notas['comandos'] ?? array(), 'nome') === array('transmitirNfeMarcados', 'imprimirMarcados'), 'notas transmitem: ' . json_encode(array_column($notas['comandos'] ?? array(), 'nome')));
$banco = new BancoFalso();
pedirJson('est', 'expedicao', 'lista/coleta', 'pagina=1', permissoes: array(20, 17), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), "(T007_Id IS NULL OR IFNULL(T007_Numero_Protocolo_Nfe, '') != '')"), 'a coleta so ve a nota autorizada');

// Transmitir: marca a nota (12) e grava a fila global.Q001, como o Enviar do legado.
$nota = static fn (array $mais = array()): array => array($mais + array(
    'T007_Id' => '55', 'T007_D024_Id' => '77', 'T007_Numero_Nota_Fiscal' => '101243', 'T007_Numero_Protocolo_Nfe' => '',
    'T007_TX_Resposta_Codigo' => '0', 'T007_TX_Timestamp_Envio_Sefaz' => '', 'T007_Flag_Almoxarifado' => 'S', 'T007_Flag_Analise_Credito' => '',
));
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('4'))->quando('FROM T007 WHERE T007_T005_Id', $nota());
[, $foi] = pedirJson('est', 'expedicao', 'comando/transmitirNfeMarcados', post: array('chaves' => array('9'), 'aba' => 'notas'), envio: true, permissoes: array(20, 17), banco: $banco, usuario: 7);
exigir(($foi['ok'] ?? false) === true, 'transmitir: ' . json_encode($foi));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'T007_TX_Resposta_Codigo = 12') && str_contains($passos, 'WHERE T007_Id = 55 AND T007_C004_Id = 3'), 'marca a nota da empresa: ' . $passos);
exigir(str_contains($passos, 'INSERT INTO `global`.`Q001`') && str_contains($passos, 'VALUES (DATABASE(), 55, 3, ') && str_contains($passos, ", 7)"), 'grava a fila com a nota, a empresa e o usuario: ' . $passos);
// Pelo Emitir NF-e, depois da ponte: o mesmo comando com as chaves, sem aba.
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('4'))->quando('FROM T007 WHERE T007_T005_Id', $nota());
[, $foi] = pedirJson('est', 'expedicao', 'comando/transmitirNfe', post: array('chaves' => array('9')), envio: true, permissoes: array(20, 17), banco: $banco, usuario: 7);
exigir(($foi['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'Q001'), 'o emitir manda as geradas para a fila');
[, $foi] = pedirJson('est', 'expedicao', 'comando/transmitirNfe', post: array('chaves' => array('9')), envio: true, permissoes: array(20), banco: $banco, usuario: 7);
exigir(($foi['ok'] ?? true) === false, 'sem a C029 17 nao transmite');
// Recusas: sem nota, autorizada, na fila há menos de 1 minuto.
foreach (array(
    'sem nota' => array(array(), Transmissao::SEM_NOTA),
    'autorizada' => array($nota(array('T007_Numero_Protocolo_Nfe' => '141260000000001')), Transmissao::AUTORIZADA),
    'na fila' => array($nota(array('T007_TX_Resposta_Codigo' => '12', 'T007_TX_Timestamp_Envio_Sefaz' => date('Y-m-d H:i:s'))), Transmissao::EM_ANDAMENTO),
) as $caso => [$resposta, $texto]) {
    $banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('4'))->quando('FROM T007 WHERE T007_T005_Id', $resposta);
    [, $recusa] = pedirJson('est', 'expedicao', 'comando/transmitirNfe', post: array('chave' => '9'), envio: true, permissoes: array(20, 17), banco: $banco);
    exigir(str_contains((string) ($recusa['geral'] ?? ''), $texto) && $banco->passos === array(), 'transmitir recusa ' . $caso . ': ' . json_encode($recusa));
}
// Parada há mais de 1 minuto vai de novo.
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('4'))->quando('FROM T007 WHERE T007_T005_Id', $nota(array('T007_TX_Resposta_Codigo' => '6', 'T007_TX_Timestamp_Envio_Sefaz' => '2026-01-01 10:00:00')));
[, $foi] = pedirJson('est', 'expedicao', 'comando/transmitirNfe', post: array('chave' => '9'), envio: true, permissoes: array(20, 17), banco: $banco);
exigir(($foi['ok'] ?? false) === true, 'a nota parada vai de novo');

// A ficha no 4: Transmitir sem protocolo, DANFE com protocolo.
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('4'))->quando('FROM T007 WHERE T007_T005_Id', $nota())->quando('FROM T005', $pedido('4'));
[, $ficha] = pedirJson('est', 'expedicao', 'form', 'acaoId=9', permissoes: array(20, 17), banco: $banco);
exigir(array_column($ficha['comandos'] ?? array(), 'nome') === array('transmitirNfe', 'imprimir'), 'a ficha da nota sem protocolo transmite: ' . json_encode(array_column($ficha['comandos'] ?? array(), 'nome')));
$autorizada = $nota(array('T007_Numero_Protocolo_Nfe' => '141260000000001'));
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('4'))->quando('FROM T007 WHERE T007_T005_Id', $autorizada);
[, $danfe] = pedirJson('est', 'expedicao', 'comando/danfeMarcada', post: array('chaves' => array('9'), 'aba' => 'coleta'), envio: true, permissoes: array(20, 17), banco: $banco, hardness: array('C031' => array('exibirValorNFDANFE' => 'S')));
$rota = (string) ($danfe['arquivo']['rota'] ?? '');
exigir(str_starts_with($rota, '/hardness3/hardness/danfe/imprimir_danfe.php?Query=' . md5('77|55')) && str_contains($rota, 'vlrNF=S&T007_Id=55&impressaoHtml=false'), 'o DANFE abre o do Hardness: ' . json_encode($danfe));


// Imprimir: um PDF com os marcados, sem mudar o status.
if (class_exists(\TCPDF::class)) {
    $entregas = sys_get_temp_dir() . '/fx-expedicao-' . getmypid();
    @mkdir($entregas);
    $banco = (new BancoFalso())
        ->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('2'))
        ->quando('D024_Nome_Empresa, D024_Nome_Fantasia, D020_Nome_Cidade', array(array(
            'T005_Id' => '9', 'T005_Data_Emissao' => '2026-12-13', 'T005_Ordem_Compra' => 'OC1', 'T005_Observacao' => '', 'T005_Nome_Status' => 'Imprimir', 'T005_Flag_Status' => '1',
            'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Nome_Fantasia' => 'ACME', 'D020_Nome_Cidade' => 'RECIFE', 'D018_UF' => 'PE', 'D022_Nome_Empresa' => '', 'Vendedor' => 'ANA',
        )))
        ->quando('FROM T006', array(array('T006_Item' => '1', 'T006_Codigo_Produto' => 'M8', 'T006_Descricao_Produto' => 'PARAFUSO', 'D082_Marca' => '', 'D037_Unidade' => 'UN', 'T006_Quantidade' => '4', 'Local' => 'A-01')));
    [, $imprimiu] = pedirJson('est', 'expedicao', 'comando/imprimirMarcados', post: array('chaves' => array('9'), 'aba' => ''), envio: true, permissoes: array(20), banco: $banco, entregas: $entregas);
    exigir(($imprimiu['arquivo']['nome'] ?? '') === 'pedido-9.pdf' && $banco->passos === array(), 'imprimir devolve o PDF e nao grava: ' . json_encode($imprimiu));
    exigir(str_contains($banco->ultima('FROM T006'), 'ORDER BY Local'), 'os itens saem pelo local');
}

echo "ok\n";
