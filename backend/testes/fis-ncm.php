<?php

// Fiscal > NCM (fis003GridNcm): as regras de NCM (D149) da empresa da sessão, com a edição na
// célula. Tudo pela C029 42.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

const NCM = array(42);
$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);

[$status] = pedirJson('fis', 'ncm', permissoes: array());
exigir($status === 403, 'sem a C029 42 a lista recusa');

// A lista: só a empresa da sessão (3), NCM ativa, em ordem de NCM.
[$status, $lista, $banco] = pedirJson('fis', 'ncm', permissoes: NCM);
$sql = $banco->ultima('FROM D149');
exigir($status === 200 && str_contains($sql, "D149_C004_Id = '3'"), 'só as regras da empresa da sessão: ' . $sql);
exigir(str_contains($sql, "D005_Flag_Ativo != 'N'") && str_contains($sql, 'ORDER BY D005_Classificacao_Fiscal'), 'só NCM ativa, em ordem de NCM: ' . $sql);
exigir(($lista['semIncluir'] ?? null) === true, 'a regra não se inclui: nasce do cadastro');
$colunas = array_column($lista['colunas'] ?? array(), 'rotulo');
foreach (array('NCM', 'EX', 'CEST', '%IPI', '%PIS', '%COFINS', 'MVA', 'ST?', '%IRPJ', '%CSLL', '% Aprox. Trib.', '%II', '%IPI Imp', '%PIS Imp',
    '%COFINS Imp', 'Descrição', 'Observação', 'Exceções venda', 'Exceções compra', 'UF ST Venda', 'UF ST Compra', 'Ind. de Escala') as $rotulo) {
    exigir(in_array($rotulo, $colunas, true), "a lista tem a coluna {$rotulo}: " . $texto($colunas));
}
exigir(count($lista['filtros'] ?? array()) === 16, 'os 16 filtros do Hardness: ' . $texto(array_column($lista['filtros'] ?? array(), 'rotulo')));
[, , $banco] = pedirJson('fis', 'ncm', query: 'D149_UF_ST=PR&D149_Flag_ST=S', permissoes: NCM);
$sql = $banco->ultima('FROM D149');
exigir(str_contains($sql, "D149_UF_ST LIKE '%PR%'") && str_contains($sql, "D149_Flag_ST = 'S'") && str_contains($sql, "D149_C004_Id = '3'"), 'o filtro soma à empresa: ' . $sql);

// A célula: a regra 9 é da empresa 3; a 10 é de outra.
$base = static fn (): BancoFalso => (new BancoFalso())
    ->quando(static fn (string $sql): bool => str_contains($sql, 'D149_C004_Id AS empresa'), static fn (string $sql): array => array(array('empresa' => str_contains($sql, "'9'") ? '3' : '4')))
    ->quando('FROM D149', array(array('D149_Id' => '9', 'D149_Aliquota_IPI' => '6.50', 'D149_Flag_ST' => 'N', 'D149_Regras_MVA' => 'MVA SP 40')));
$celula = static fn (string $campo, string $valor, string $chave = '9', array $permissoes = NCM): array => pedirJson(
    'fis', 'ncm', 'celula', post: array('chave' => $chave, 'campo' => $campo, 'valor' => $valor), envio: true, permissoes: $permissoes, banco: $base(),
);
[, $r, $banco] = $celula('D149_Aliquota_IPI', '6,50');
$passo = $banco->passos[0] ?? '';
exigir(($r['ok'] ?? null) === true && str_starts_with($passo, 'UPDATE D149 SET D149_Aliquota_IPI') && str_contains($passo, '6.50') && !str_contains($passo, 'D149_Aliquota_PIS'), 'a célula grava só o IPI: ' . $texto(array($r, $banco->passos)));
exigir(str_contains(implode("\n", $banco->passos), 'T162'), 'a alteração vai para a auditoria: ' . $texto($banco->passos));
[, $r] = $celula('D149_Regras_MVA', 'mva sp 40');
exigir(($r['ok'] ?? null) === true, 'a exceção de venda se edita na célula: ' . $texto($r));
[, $r, $banco] = $celula('D149_Flag_ST', '');
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a ST não fica sem escolha (D149.php:9): ' . $texto($r));

foreach (array('D005_Classificacao_Fiscal', 'D005_Flag_Aplicacao', 'D005_Observacao', 'D149_C004_Id') as $campo) {
    [$status, , $banco] = $celula($campo, '1');
    exigir($status === 404 && $banco->passos === array(), "{$campo} não se edita nesta lista");
}
[, $r, $banco] = $celula('D149_Aliquota_IPI', '6,50', '10');
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a regra de outra empresa não grava: ' . $texto($r));
[$status, , $banco] = $celula('D149_Aliquota_IPI', '6,50', '9', array());
exigir($status === 403 && $banco->passos === array(), 'sem a C029 42 a célula recusa');

// Sem chave seria uma inclusão: a regra nasce do cadastro da NCM, nunca daqui.
[, $r, $banco] = pedirJson('fis', 'ncm', 'form', post: array('D149_Flag_ST' => 'N', 'D149_Aliquota_IPI' => '5,00'), envio: true, permissoes: NCM, banco: $base());
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'a rota não inclui regra: ' . $texto($r));

// A ficha (fis003FormNCMAlterar): a NCM do cadastro à vista, só para leitura, e os campos que a lista não tem.
$ficha = static fn (): BancoFalso => (new BancoFalso())
    ->quando('JOIN D005', array(array('D005_Classificacao_Fiscal' => '73181500', 'D005_Flag_Aplicacao' => '01', 'D005_Observacao' => 'PARAFUSOS')))
    ->quando(static fn (string $sql): bool => str_contains($sql, 'D149_C004_Id AS empresa'), static fn (string $sql): array => array(array('empresa' => str_contains($sql, "'9'") ? '3' : '4')))
    ->quando('FROM D149', array(array('D149_Id' => '9', 'D149_Flag_ST' => 'N')))
    ->quando('FROM D088', array(array('D088_Id' => '4', 'D088_Codigo_ST' => '50', 'D088_Descricao' => 'SAIDA TRIBUTADA')));
[, $r] = pedirJson('fis', 'ncm', 'form', 'acaoId=9', permissoes: NCM, banco: $ficha());
$campos = array_column($r['campos'] ?? array(), null, 'id');
$cabecalho = $texto($r['cabecalho'] ?? null);
exigir(($r['cabecalho']['selos'] ?? null) === array(), 'o contrato do desktop exige os selos, mesmo vazios: ' . $cabecalho);
exigir(str_contains($cabecalho, '73181500') && str_contains($cabecalho, 'PARAFUSOS') && str_contains($cabecalho, '"01"'), 'o cabeçalho mostra a NCM, a EX e a descrição: ' . $cabecalho);
foreach (array('D149_Aliquota_ICMS_Interno_Compra', 'D149_D088_Id', 'D149_Flag_Isento_PIS', 'D149_Situacao_Tributaria_PIS', 'D149_Flag_Isento_COFINS', 'D149_Situacao_Tributaria_COFINS') as $campo) {
    exigir(isset($campos[$campo]) && !isset($campos[$campo]['somenteLeitura']), "a ficha edita {$campo}");
}
$grupos = array_column($r['secoes'][0]['grupos'] ?? array(), 'campos', 'rotulo');
exigir(($grupos['Situação tributária do IPI de venda (vazio usa a da CFOP)'] ?? null) === array('D149_D088_Id') && ($campos['D149_D088_Id']['opcoes'][0]['valor'] ?? null) === '', 'o IPI de venda aceita vazio e diz que vale a CFOP: ' . $texto($campos['D149_D088_Id'] ?? null));
$cst = array_column($campos['D149_Situacao_Tributaria_PIS']['opcoes'] ?? array(), 'valor');
exigir(count($cst) === 34 && $cst[1] === '01' && end($cst) === '99' && $cst === array_column($campos['D149_Situacao_Tributaria_COFINS']['opcoes'] ?? array(), 'valor'), 'as 33 situações de PIS e COFINS, mais a vazia: ' . $texto($cst));

$enviado = array('D149_Flag_ST' => 'S', 'D149_Aliquota_ICMS_Interno_Compra' => '19,50', 'D149_D088_Id' => '', 'D149_Flag_Isento_PIS' => 'N',
    'D149_Situacao_Tributaria_PIS' => '01', 'D149_Regras_MVA' => 'MVA SP 40', 'D005_Classificacao_Fiscal' => '99999999', 'D005_Observacao' => 'OUTRA');
[, $r, $banco] = pedirJson('fis', 'ncm', 'form', 'acaoId=9', post: $enviado, envio: true, permissoes: NCM, banco: $ficha());
$gravado = implode("\n", $banco->passos);
exigir(($r['ok'] ?? null) === true && str_contains($gravado, "D149_Aliquota_ICMS_Interno_Compra = '19.50'") && str_contains($gravado, "D149_Situacao_Tributaria_PIS = '01'"), 'a ficha grava: ' . $texto(array($r, $banco->passos)));
exigir(!str_contains($gravado, 'UPDATE D005') && !str_contains($gravado, '99999999'), 'a ficha da empresa não mexe no cadastro: ' . $gravado);
exigir(str_contains($gravado, 'T162'), 'a gravação da ficha vai para a auditoria');
// O que a ficha grava é o que o cálculo do imposto lê.
preg_match("/D149_Regras_MVA = '([^']*)'/", $gravado, $excecao);
exigir(\Fx\Dominio\Fiscal\RegrasDaNcm::valor($excecao[1] ?? '', array('MVA'), 'SP') === 40.0, 'o cálculo lê a exceção gravada: ' . $texto($excecao));
[, $r, $banco] = pedirJson('fis', 'ncm', 'form', 'acaoId=10', post: $enviado, envio: true, permissoes: NCM, banco: $ficha());
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'a ficha de outra empresa não grava: ' . $texto($r));

// A escolha vazia fica em branco na lista, como no Hardness.
[, $lista] = pedirJson('fis', 'ncm', permissoes: NCM, banco: (new BancoFalso())->quando('FROM D149', array(array('D149_Id' => '9', 'D149_Flag_ST' => null, 'D149_Indicador_Escala' => ''))));
exigir(!in_array('...', $lista['linhas'][0]['celulas'] ?? array('...'), true), 'sem reticências na célula vazia: ' . $texto($lista['linhas'] ?? null));

// Da regra da empresa se abre o cadastro da mesma NCM.
$atalho = static fn (string $chave): array => pedirJson('fis', 'ncm', 'comando/cadastro', post: array('chave' => $chave), envio: true, permissoes: NCM, banco: (new BancoFalso())
    ->quando(static fn (string $sql): bool => str_contains($sql, 'D149_C004_Id AS empresa'), static fn (string $sql): array => array(array('empresa' => str_contains($sql, "'9'") ? '3' : '4')))
    ->quando('SELECT D149_D005_Id', static fn (string $sql): array => str_contains($sql, "'9'") ? array(array('D149_D005_Id' => '7')) : array()));
[, $r] = pedirJson('fis', 'ncm', 'form', 'acaoId=9', permissoes: NCM, banco: $ficha());
exigir(in_array('cadastro', array_column($r['comandos'] ?? array(), 'nome'), true), 'a ficha tem o atalho: ' . $texto($r['comandos'] ?? null));
[, $r] = $atalho('9');
exigir(($r['abrir']['chave'] ?? '') === '7' && ($r['abrir']['rota'] ?? '') === '/fx/fis/ncmcadastro/', 'o atalho abre o cadastro da mesma NCM: ' . $texto($r));
[, $r] = $atalho('10');
exigir(($r['ok'] ?? null) !== true && !isset($r['abrir']), 'a regra de outra empresa não abre: ' . $texto($r));

// O menu sai de backend/menu/entradas.php (docs/adr/0024): NCM abre a tela nova, e o FIS003 do legado continua valendo.
$menu = array_column(require dirname(__DIR__) . '/menu/entradas.php', null, 'codigo');
exigir(($menu['NCM']['tela'] ?? '') === 'fis/ncm' && !isset($menu['NCM']['legado']), 'o menu NCM abre a tela nova: ' . $texto($menu['NCM'] ?? null));
exigir(($menu['NCM']['c029'] ?? null) === 42 && in_array('FIS003', $menu['NCM']['sinonimos'] ?? array(), true), 'NCM pede a C029 42 e atende por FIS003');

echo "ok\n";
