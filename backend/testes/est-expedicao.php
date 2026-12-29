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
exigir($status === 200 && array_column($lista['abas'], 'rotulo') === array('Separação', 'Conferência', 'Emitir NF', 'Notas', 'Aguardando coleta', 'Coletados', 'Divergências', 'Geral', 'Pedidos retornados', 'Correios'), 'as etapas sem Imprimir, e as abas que faltavam: ' . json_encode($lista['abas'] ?? null));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T005_Flag_Status IN ('1', '2')") && str_contains($sql, 'T005_C004_Id = 3'), 'a separacao junta o 1 e o 2, da empresa: ' . $sql);
exigir(($lista['incluir']['permitido'] ?? true) === false && ($lista['semIncluir'] ?? false) === true, 'a expedicao nao inclui pedido nem mostra o Incluir');
exigir(array_column($lista['comandos'], 'nome') === array('separadoMarcados', 'imprimirMarcados'), 'a separacao tem Separado e Imprimir nos marcados');
foreach (array('conferencia' => "('10')", 'emitir' => "('3')", 'coleta' => "('4')") as $aba => $filtro) {
    $banco = new BancoFalso();
    [, $daAba] = pedirJson('est', 'expedicao', 'lista/' . $aba, 'pagina=1', permissoes: array(20), banco: $banco);
    exigir(str_contains($banco->ultima('LIMIT'), 'T005_Flag_Status IN ' . $filtro), 'a aba ' . $aba . ' filtra o status');
    $esperados = $aba === 'coleta' ? array('danfeMarcada', 'enviarEmailMarcados', 'imprimirMarcados') : array('imprimirMarcados');
    exigir(array_column($daAba['comandos'] ?? array(), 'nome') === $esperados, 'os comandos da aba ' . $aba . ': ' . json_encode(array_column($daAba['comandos'] ?? array(), 'nome')));
}

$pedido = static fn (string $flag, array $mais = array()): array => array($mais + array(
    'T005_Id' => '9', 'T005_Flag_Status' => $flag, 'T005_Nome_Status' => 'X', 'T005_Valor_Total' => '60',
    'T005_Quantidade_Volumes' => '0', 'T005_Especie' => '', 'T005_Peso_Bruto' => '1.5', 'T005_Peso_Liquido' => '1.2',
    'T005_Estoque_Box' => '', 'T005_Flag_ACP' => '1', 'T005_Flag_Expedicao' => '1', 'T005_Flag_Pdv_Importado' => 'N',
    'D024_Nome_Fantasia' => 'ACME', 'D022_Nome_Empresa' => 'TRANSP', 'Vendedor' => 'ANA',
));

// A ficha: os comandos pela etapa.
foreach (array('1' => array('separado', 'limparSeparacao', 'imprimir'), '2' => array('separado', 'limparSeparacao', 'imprimir'), '10' => array('conferido', 'imprimir'), '3' => array('imprimir')) as $flag => $esperados) {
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

// Separado a mais que o pedido (EST002.php:238-254): recusa antes de gravar e diz cada item, sem mandar ao Hardness.
$banco = (new BancoFalso())->quando('T006_Quantidade < T006_Quantidade_Separacao', array(
    array('T006_Codigo_Produto' => 'P10', 'T006_Quantidade' => '4.00000', 'T006_Quantidade_Separacao' => '6.50000'),
    array('T006_Codigo_Produto' => 'P20', 'T006_Quantidade' => '1000.00000', 'T006_Quantidade_Separacao' => '2000.00000'),
))->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('2'))
    ->quando('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Pdv_Importado', array(array('T005_Flag_Status' => '2', 'T005_Nome_Status' => 'Separando', 'T005_Flag_Pdv_Importado' => 'N')));
[, $recusa] = pedirJson('est', 'expedicao', 'comando/separado', post: array('chave' => '9'), envio: true, permissoes: array(20), banco: $banco);
$texto = (string) ($recusa['geral'] ?? '');
exigir(str_contains($texto, 'P10 (pedido 4, separado 6,5); P20 (pedido 1.000, separado 2.000)') && str_contains($texto, 'Limpar separação') && !str_contains($texto, 'Hardness')
    && !str_contains(implode("\n", $banco->passos), 'UPDATE'), 'o separado a mais lista os itens e nada grava: ' . json_encode($recusa, JSON_UNESCAPED_UNICODE));

// O item em duas linhas da T238: a divisão que soma o pedido fica; a zerada volta inteira na primeira linha, e o gatilho não dobra.
$divididos = static fn (string $a, string $b): array => array(
    array('T006_Id' => '1', 'T006_T005_Id' => '9', 'T006_T066_Id' => '71', 'D004_Id' => '70', 'T238_Id' => '500', 'T006_Quantidade_Separacao' => '4', 'T238_Quantidade_Separacao' => $a),
    array('T006_Id' => '1', 'T006_T005_Id' => '9', 'T006_T066_Id' => '71', 'D004_Id' => '70', 'T238_Id' => '501', 'T006_Quantidade_Separacao' => '4', 'T238_Quantidade_Separacao' => $b),
);
foreach (array('dividido' => array('1', '3', array()), 'limpo' => array('0', '0', array('4.00000 WHERE T238_Id = 500', '0.00000 WHERE T238_Id = 501'))) as $caso => [$a, $b, $grava]) {
    $banco = (new BancoFalso())->quando('SELECT T006_Id, T006_T005_Id, T006_T066_Id', $divididos($a, $b))
        ->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('2'))
        ->quando('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Pdv_Importado', array(array('T005_Flag_Status' => '2', 'T005_Nome_Status' => 'Separando', 'T005_Flag_Pdv_Importado' => 'N')))
        ->quando('SELECT T005_Flag_Status FROM T005', array(array('T005_Flag_Status' => '10')));
    [, $foi] = pedirJson('est', 'expedicao', 'comando/separado', post: array('chave' => '9'), envio: true, permissoes: array(20), banco: $banco);
    $daT238 = array_values(array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'T238')));
    exigir(($foi['ok'] ?? false) === true && count($daT238) === count($grava), 'o item ' . $caso . ' anda: ' . json_encode(array($foi, $daT238)));
    foreach ($grava as $k => $fim) {
        exigir(str_ends_with($daT238[$k], $fim), 'o item ' . $caso . ': ' . $daT238[$k]);
    }
}

// Limpar separação (est002LimparSeparados, grid_func-ajax.php:872-880): confirma antes, só na separação, sem nota ativa, tudo ou nada.
$bancoLimpar = static fn (string $flag = '2', array $nota = array()): BancoFalso => (new BancoFalso())
    ->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido($flag))
    ->quando('SELECT T005_Flag_Status, T005_Nome_Status, T005_Flag_Pdv_Importado', array(array('T005_Flag_Status' => $flag, 'T005_Nome_Status' => 'Conferindo', 'T005_Flag_Pdv_Importado' => 'N')))
    ->quando('FROM T007', $nota);
$limpar = static fn (?BancoFalso $falso, array $permissoes = array(20), array $post = array('confirmado' => 'S')): array => pedirJson('est', 'expedicao', 'comando/limparSeparacao', post: array('chave' => '9') + $post, envio: true, permissoes: $permissoes, banco: $falso, usuario: 7);
$banco = $bancoLimpar();
[, $limpou] = $limpar($banco);
$sql = implode("\n", $banco->passos);
exigir(($limpou['ok'] ?? false) === true && str_contains($sql, 'UPDATE T238 SET T238_Quantidade_Separacao = 0 WHERE T238_T005_Id = 9') && str_contains($sql, 'UPDATE T006 SET T006_Quantidade_Separacao = 0 WHERE T006_T005_Id = 9')
    && str_contains($sql, 'Limpou a separação') && end($banco->passos) === 'COMMIT', 'limpa a T238 e o T006: ' . json_encode(array($limpou, $sql)));
exigir(str_contains($banco->ultima('FOR UPDATE'), 'T005_Id = 9'), 'trava o pedido antes de conferir a etapa');
$banco = $bancoLimpar();
[, $pergunta] = $limpar($banco, post: array());
exigir(($pergunta['ok'] ?? true) === false && str_contains((string) ($pergunta['confirmar'] ?? ''), 'locação') && $banco->passos === array(), 'pergunta antes e avisa da divisão: ' . json_encode($pergunta));
[, $limpou] = $limpar($bancoLimpar('1'));
exigir(($limpou['ok'] ?? false) === true, 'o 1 também é separação: ' . json_encode($limpou));
$banco = $bancoLimpar();
[$status] = $limpar($banco, array(14));
exigir($status === 403 && $banco->passos === array(), 'sem a C029 20 nao limpa');
foreach (array('de outra empresa' => array((new BancoFalso())->quando('FROM T005', array()), 'não encontrado'), 'na conferencia' => array($bancoLimpar('10'), 'status Conferindo'),
    'com nota' => array($bancoLimpar('2', array(array('T007_Id' => '5'))), 'NF-e ativa')) as $caso => [$banco, $motivo]) {
    [, $recusa] = $limpar($banco);
    exigir(($recusa['ok'] ?? true) === false && str_contains((string) ($recusa['geral'] ?? ''), $motivo) && !str_contains(implode("\n", $banco->passos), 'UPDATE'), 'limpar recusa ' . $caso . ': ' . json_encode($recusa));
}
foreach (array('UPDATE T238', 'UPDATE T006', 'INSERT INTO T178') as $passo) {
    $banco = $bancoLimpar();
    $banco->recusar = array($passo);
    [, $recusa] = $limpar($banco);
    exigir(($recusa['ok'] ?? true) === false && end($banco->passos) === 'ROLLBACK', 'a falha em ' . $passo . ' desfaz: ' . json_encode($recusa));
}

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

// Gerar NF-e: na ficha do 3 com a C029 17; o servidor confere a etapa e gera a nota no framework
// (GeracaoDaNota, ADR 0044; a geração de verdade está em dominio-nota-banco.php). Sem continuação.
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('3'))->quando('FROM T005', $pedido('3'));
[, $ficha] = pedirJson('est', 'expedicao', 'form', 'acaoId=9', permissoes: array(20, 17), banco: $banco);
exigir(array_column($ficha['comandos'] ?? array(), 'nome') === array('gerarNfe', 'imprimir'), 'o 3 gera NF-e com a C029 17');
[, $daAba] = pedirJson('est', 'expedicao', 'lista/emitir', 'pagina=1', permissoes: array(20, 17), banco: new BancoFalso());
exigir(array_column($daAba['comandos'] ?? array(), 'nome') === array('gerarNfeMarcados', 'imprimirMarcados'), 'a aba Emitir NF gera NF-e com a C029 17');
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('3'));
[, $gerou] = pedirJson('est', 'expedicao', 'comando/gerarNfeMarcados', post: array('chaves' => array('9'), 'aba' => 'emitir'), envio: true, permissoes: array(20, 17), banco: $banco);
exigir(!isset($gerou['continuar']) && ($gerou['ok'] ?? true) === false && str_starts_with((string) ($gerou['geral'] ?? ''), 'Pedido 9: '), 'gerar NF-e roda no servidor e diz o motivo por pedido: ' . json_encode($gerou));
exigir(!str_contains(implode(';', $banco->passos), 'T005_Flag_Marcado'), 'sem marca de lote: ' . implode(';', $banco->passos));
[$status, $semPerfil] = pedirJson('est', 'expedicao', 'comando/gerarNfeMarcados', post: array('chaves' => array('9'), 'aba' => 'emitir'), envio: true, permissoes: array(20), banco: (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('3')));
exigir(($semPerfil['ok'] ?? true) === false && !isset($semPerfil['continuar']), 'sem a C029 17 nao gera: ' . $status . json_encode($semPerfil));
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('10'));
[, $recusa] = pedirJson('est', 'expedicao', 'comando/gerarNfe', post: array('chave' => '9'), envio: true, permissoes: array(20, 17), banco: $banco);
exigir(($recusa['geral'] ?? '') === 'Pedido 9: O pedido não está na etapa Emitir NF.' && $banco->passos === array(), 'fora do 3 nao gera');
$banco = (new BancoFalso())->quando('D024_Nome_Fantasia, D022_Nome_Empresa', $pedido('10'));
[, $gerou] = pedirJson('est', 'expedicao', 'comando/gerarNfe', post: array('chave' => '9'), envio: true, permissoes: array(20, 17), banco: $banco, hardness: array('C031' => array('pedidoGerarNFEmQualquerStatus' => 'S')));
exigir(($gerou['geral'] ?? '') !== 'Pedido 9: O pedido não está na etapa Emitir NF.' && str_starts_with((string) ($gerou['geral'] ?? ''), 'Pedido 9: '), 'com pedidoGerarNFEmQualquerStatus o 10 tenta gerar: ' . json_encode($gerou));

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
$banco->quando('FROM T007 LEFT JOIN C004', array(array('T007_Id' => '55', 'T007_C004_Id' => '1', 'T007_Numero_Nota_Fiscal' => '101243',
    'T007_Chave_Acesso_Nfe' => '', 'T007_Numero_Protocolo_Nfe' => '141260000000001', 'T007_Data_Emissao' => '2026-12-15', 'T007_Arquivo_XML' => '',
    'T007_Flag_Cancelada' => 'N', 'C004_Logo_Marca' => '')));
[, $danfe] = pedirJson('est', 'expedicao', 'comando/danfeMarcada', post: array('chaves' => array('9'), 'aba' => 'coleta'), envio: true, permissoes: array(20, 17), banco: $banco);
exigir(str_contains((string) ($danfe['geral'] ?? ''), \Fx\Dominio\Fiscal\Nfe\Danfe::SEM_XML) && !isset($danfe['arquivo']), 'o DANFE é do framework e avisa sem XML: ' . json_encode($danfe));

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
