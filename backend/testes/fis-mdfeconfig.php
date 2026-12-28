<?php

// Configuração > MDF-e (fis012TabConfiguracaoMDFe): Veículos na lista própria, Lacres e Seguradoras
// nas abas, com as apólices e as averbações na ficha da seguradora. Tudo pela C029 242.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

const MDFE = array(242);

foreach (array('mdfeconfig', 'lacres', 'seguradoras', 'apolices', 'averbacoes') as $tela) {
    [$status] = pedirJson('fis', $tela, permissoes: array());
    exigir($status === 403, "sem a C029 242 fis/{$tela} recusa");
}

// As abas do tab.php:347-349, e os Inativos das listas do legado.
[$status, $lista, $banco] = pedirJson('fis', 'mdfeconfig', permissoes: MDFE);
exigir($status === 200 && array_column($lista['abas'], 'rotulo') === array('Veículos', 'Inativos', 'Lacres', 'Seguradoras'), 'as abas: ' . json_encode(array_column($lista['abas'] ?? array(), 'rotulo')));
exigir(in_array('/fx/fis/lacres/', array_column($lista['abas'], 'rota'), true) && in_array('/fx/fis/seguradoras/', array_column($lista['abas'], 'rota'), true), 'Lacres e Seguradoras abrem a tela de cada um');
exigir(str_contains($banco->ultima('FROM D170'), "D170_Flag_Ativo = 'S' AND D170_C004_Id = '3'"), 'os veículos ativos da empresa atual: ' . $banco->ultima('FROM D170'));
[, , $banco] = pedirJson('fis', 'mdfeconfig', 'lista/inativos', permissoes: MDFE);
exigir(str_contains($banco->ultima('FROM D170'), "D170_Flag_Ativo = 'N'"), 'a aba Inativos: ' . $banco->ultima('FROM D170'));

// Veículo: grava com a empresa atual; reboque não tem motorista; a placa não se repete na UF.
$veiculo = array('D170_Identificacao_Veiculo' => 'CAMINHÃO', 'D170_Placa' => 'ABC1D23', 'D170_Tara' => '5000', 'D170_D018_Id' => '25', 'D170_Flag_Rodado' => '01', 'D170_Flag_Carroceria' => '02', 'D170_Categoria' => '2', 'D170_Flag_Ativo' => 'S');
$uf = static fn (string $funcao = 'MOTORISTA'): BancoFalso => (new BancoFalso())
    ->quando('D109_Funcao AS funcao', array(array('funcao' => $funcao)))
    ->quando('FROM D109', array(array('D109_Id' => '4', 'D109_Nome' => 'JOÃO', 'D109_Funcao' => $funcao)))
    ->quando('FROM D018', array(array('D018_Id' => '25', 'D018_UF' => 'SP')));
[, $r, $banco] = pedirJson('fis', 'mdfeconfig', 'form', post: $veiculo, envio: true, permissoes: MDFE, banco: $uf());
exigir(($r['ok'] ?? null) === true && in_array("UPDATE D170 SET D170_C004_Id = '3' WHERE D170_Id = '1'", $banco->passos, true), 'o veículo fica com a empresa atual: ' . json_encode(array($r, $banco->passos)));
[, $r] = pedirJson('fis', 'mdfeconfig', 'form', post: array('D170_Categoria' => '1', 'D170_D109_Id' => '4') + $veiculo, envio: true, permissoes: MDFE, banco: $uf());
[, $tracao] = pedirJson('fis', 'mdfeconfig', 'form', post: array('D170_D109_Id' => '4') + $veiculo, envio: true, permissoes: MDFE, banco: $uf());
exigir(($tracao['ok'] ?? null) === true, 'tração com motorista grava: ' . json_encode($tracao));
exigir(str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'Reboque'), 'reboque com motorista é recusado: ' . json_encode($r));
[, $r] = pedirJson('fis', 'mdfeconfig', 'form', post: array('D170_D109_Id' => '4') + $veiculo, envio: true, permissoes: MDFE, banco: $uf('VENDEDOR'));
exigir(str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'Motorista'), 'o motorista padrão tem a função Motorista: ' . json_encode($r));
[, $r, $banco] = pedirJson('fis', 'mdfeconfig', 'form', post: $veiculo, envio: true, permissoes: MDFE, banco: $uf()->quando("D170_Placa = 'ABC1D23'", array(array('D170_Id' => '9'))));
exigir(str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'placa') && $banco->passos === array(), 'placa repetida na UF é recusada: ' . json_encode($r));

// O veículo de outra empresa não abre.
[$status] = pedirJson('fis', 'mdfeconfig', 'form', 'acaoId=9', permissoes: MDFE, banco: (new BancoFalso())->quando('D170_C004_Id AS empresa', array(array('empresa' => '8'))));
exigir($status !== 200, 'veículo de outra empresa não abre: ' . $status);

// Lacres: da empresa atual, com Inativos.
[$status, $lista, $banco] = pedirJson('fis', 'lacres', permissoes: MDFE);
exigir($status === 200 && array_column($lista['abas'], 'rotulo') === array('Lacres', 'Inativos') && str_contains($banco->ultima('FROM D171'), "D171_C004_Id = '3'"), 'os lacres da empresa: ' . json_encode(array_column($lista['abas'] ?? array(), 'rotulo')));
[, $r, $banco] = pedirJson('fis', 'lacres', 'form', post: array('D171_Descricao' => 'LACRE', 'D171_Numero_Lacre' => '123', 'D171_Tipo' => '3', 'D171_Flag_Ativo' => 'S'), envio: true, permissoes: MDFE);
exigir(($r['ok'] ?? null) === true && in_array("UPDATE D171 SET D171_C004_Id = '3' WHERE D171_Id = '1'", $banco->passos, true), 'o lacre fica com a empresa atual: ' . json_encode(array($r, $banco->passos)));

// Seguradoras: da empresa, com Inativas; a ficha leva as apólices, e a da apólice as averbações.
[$status, $lista, $banco] = pedirJson('fis', 'seguradoras', permissoes: MDFE);
exigir($status === 200 && array_column($lista['abas'], 'rotulo') === array('Seguradoras', 'Inativas') && str_contains($banco->ultima('FROM D172'), "D172_C004_Id = '3'"), 'as seguradoras da empresa: ' . json_encode(array_column($lista['abas'] ?? array(), 'rotulo')));
$seguradora = static fn (): BancoFalso => (new BancoFalso())
    ->quando('D172_C004_Id AS empresa', array(array('empresa' => '3')))
    ->quando('FROM D174', array(array('D174_Id' => '7', 'D174_D173_Id' => '5', 'D174_Descricao' => 'CARGA', 'D174_Numero_Averbacao' => '99')))
    ->quando('FROM D173', array(array('D173_Id' => '5', 'D173_D172_Id' => '2', 'D173_Identificacao' => 'APÓLICE', 'D173_Numero_Apolice' => '123', 'D173_Flag_Ativo' => 'S')))
    ->quando('FROM D172', array(array('D172_Id' => '2', 'D172_Nome' => 'SEGURA', 'D172_C004_Id' => '3', 'D172_Flag_Ativo' => 'S')));
[, $ficha] = pedirJson('fis', 'seguradoras', 'form', 'acaoId=2', permissoes: MDFE, banco: $seguradora());
exigir(($ficha['filhas'][0]['rota'] ?? '') === '/fx/fis/seguradoras/filha/apolices/2/', 'a ficha da seguradora leva as apólices: ' . json_encode($ficha['filhas'] ?? null));
[, $r, $banco] = pedirJson('fis', 'seguradoras', 'filha/apolices/2/form', post: array('D173_Identificacao' => 'NOVA', 'D173_Numero_Apolice' => '456', 'D173_Flag_Ativo' => 'S'), envio: true, permissoes: MDFE, banco: $seguradora());
exigir(($r['ok'] ?? null) === true && str_contains(implode(' ', $banco->passos), "D173_D172_Id"), 'a apólice grava presa à seguradora: ' . json_encode(array($r, $banco->passos)));
[, $ficha] = pedirJson('fis', 'apolices', 'form', 'acaoId=5', permissoes: MDFE, banco: $seguradora());
exigir(($ficha['filhas'][0]['rota'] ?? '') === '/fx/fis/apolices/filha/averbacoes/5/', 'a ficha da apólice leva as averbações: ' . json_encode($ficha['filhas'] ?? null));

// Averbação de MDF-e transmitido ou finalizado não se altera nem se exclui (configuracoes/D174.php).
$averbacao = static fn (array $mdfe): BancoFalso => (new BancoFalso())
    ->quando('T276_Numero_Protocolo_MDFe AS protocolo', array($mdfe))
    ->quando('D172_C004_Id AS empresa', array(array('empresa' => '3')))
    ->quando('FROM D173', array(array('D173_Id' => '5', 'D173_D172_Id' => '2')))
    ->quando('FROM D174', array(array('D174_Id' => '7', 'D174_D173_Id' => '5', 'D174_Descricao' => 'CARGA', 'D174_Numero_Averbacao' => '99')));
$transmitida = $averbacao(array('protocolo' => '135', 'travar' => 'N'));
[, $r, $banco] = pedirJson('fis', 'apolices', 'filha/averbacoes/5/form', 'acaoId=7', post: array('D174_Descricao' => 'X', 'D174_Numero_Averbacao' => '1'), envio: true, permissoes: MDFE, banco: $transmitida);
exigir(str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'transmitida') && $banco->passos === array(), 'averbação de MDF-e transmitido não se altera: ' . json_encode($r));
$finalizada = $averbacao(array('protocolo' => '', 'travar' => 'S'));
[, $r, $banco] = pedirJson('fis', 'apolices', 'filha/averbacoes/5/comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: MDFE, banco: $finalizada);
exigir(str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'finalizada') && $banco->passos === array(), 'averbação de MDF-e finalizado não se exclui: ' . json_encode($r));

[, $r] = pedirJson('fis', 'apolices', 'filha/averbacoes/5/form', 'acaoId=7', post: array('D174_Descricao' => 'X', 'D174_Numero_Averbacao' => '1'), envio: true, permissoes: MDFE, banco: $averbacao(array('protocolo' => '', 'travar' => 'N')));
exigir(($r['ok'] ?? null) === true, 'averbação sem MDF-e fechado se altera: ' . json_encode($r));

// Abertas sozinhas, apólice e averbação não gravam sem o pai, e a de outra empresa não abre.
[, $r, $banco] = pedirJson('fis', 'apolices', 'form', post: array('D173_Identificacao' => 'SOLTA', 'D173_Numero_Apolice' => '1', 'D173_Flag_Ativo' => 'S'), envio: true, permissoes: MDFE);
exigir($banco->passos === array() && str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'seguradora'), 'apólice sem seguradora não grava: ' . json_encode($r));
[, $r, $banco] = pedirJson('fis', 'averbacoes', 'form', post: array('D174_Descricao' => 'SOLTA', 'D174_Numero_Averbacao' => '1'), envio: true, permissoes: MDFE);
exigir($banco->passos === array() && str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'apólice'), 'averbação sem apólice não grava: ' . json_encode($r));
[$status] = pedirJson('fis', 'apolices', 'form', 'acaoId=5', permissoes: MDFE, banco: (new BancoFalso())->quando('D172_C004_Id AS empresa', array(array('empresa' => '8'))));
exigir($status !== 200, 'apólice de outra empresa não abre: ' . $status);

[, , $banco] = pedirJson('fis', 'apolices', permissoes: MDFE);
exigir(str_contains($banco->ultima('FROM D173'), "D172_C004_Id = '3'"), 'a lista das apólices só tem as da empresa: ' . $banco->ultima('FROM D173'));
[, , $banco] = pedirJson('fis', 'averbacoes', permissoes: MDFE);
exigir(str_contains($banco->ultima('FROM D174'), "D172_C004_Id = '3'"), 'a lista das averbações só tem as da empresa: ' . $banco->ultima('FROM D174'));

// Registro em uso não se exclui (Servico\Exclusao), em cada cadastro. O vínculo é o que a base tem: o legado
// procura as colunas {X}_{tabela}_Id de todas as tabelas (gPegaRelacionamento2, referencia/sistema/confSistema.php:284).
// Nenhuma tabela aponta para a averbação (D174): o que a segura é o MDF-e fechado, conferido acima.
$vinculos = array('mdfeconfig' => array('D170', 'T283'), 'lacres' => array('D171', 'T280'), 'seguradoras' => array('D172', 'T279'), 'apolices' => array('D173', 'C004'));
foreach ($vinculos as $tela => [$tabela, $usa]) {
    $emUso = (new BancoFalso())
        ->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => $usa, 'COLUMN_NAME' => "{$usa}_{$tabela}_Id", 'TABLE_COMMENT' => '')))
        ->quando('C004_Id AS empresa', array(array('empresa' => '3')))
        ->quando('SELECT * FROM ', array(array('existe' => '1')))
        ->quando('SELECT 1 FROM ', array(array('1' => '1')));
    [, $r, $banco] = pedirJson('fis', $tela, 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: MDFE, banco: $emUso);
    exigir(str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), 'usado em ' . $usa) && !in_array("DELETE FROM {$tabela} WHERE {$tabela}_Id = 2", $banco->passos, true), "fis/{$tela} em uso não se exclui: " . json_encode($r));
}

echo "ok\n";
