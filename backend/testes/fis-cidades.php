<?php

// Fiscal > Cidades (fis005): a lista da D020, a ficha com as travas da configuracoes/D020.php e os
// bairros (D139) da cidade como lista filha. Tudo pela C029 45.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__) . '/publico/menu.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

const CIDADES = array(45);
$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);

foreach (array('cidades', 'bairros') as $tela) {
    [$status] = pedirJson('fis', $tela, permissoes: array());
    exigir($status === 403, "sem a C029 45 fis/{$tela} recusa");
}

[$status, $lista, $banco] = pedirJson('fis', 'cidades', query: 'D020_Nome_Cidade=CURI', permissoes: CIDADES);
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'UF', 'Cidade', 'IBGE', 'Trans. Padrão'), 'as colunas do legado: ' . $texto($lista['colunas'] ?? null));
exigir(str_contains($banco->ultima('FROM D020'), 'CURI'), 'a lista filtra pela cidade: ' . $banco->ultima('FROM D020'));

$cidade = array('D020_D018_Id' => '16', 'D020_Nome_Cidade' => 'NOVA CIDADE', 'D020_Codigo_IBGE' => '4100001', 'D020_D022_Id' => '', 'D020_Flag_IPI' => 'N', 'D020_Flag_ICMS' => 'S');
$existe = static fn (): BancoFalso => new BancoFalso(array(array('existe' => '1')));
[, $r, $banco] = pedirJson('fis', 'cidades', 'form', post: $cidade, envio: true, permissoes: CIDADES, banco: $existe());
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D020 ') && str_contains($banco->passos[0], '4100001'), 'a cidade grava na D020: ' . $texto(array($r, $banco->passos)));

[, $r, $banco] = pedirJson('fis', 'cidades', 'form', post: array('D020_D018_Id' => '', 'D020_Nome_Cidade' => '', 'D020_Codigo_IBGE' => '') + $cidade, envio: true, permissoes: CIDADES, banco: $existe());
$erros = array_keys($r['erros'] ?? array());
sort($erros);
exigir(($r['ok'] ?? null) === false && $erros === array('D020_Codigo_IBGE', 'D020_D018_Id', 'D020_Nome_Cidade'), 'sem UF, nome e IBGE não grava (D020.php:2-10): ' . $texto($r));

// O IBGE vai na NF-e; a coluna é int(7), e a base sem modo estrito gravaria 0 no lugar das letras.
[, $r, $banco] = pedirJson('fis', 'cidades', 'form', post: array('D020_Codigo_IBGE' => '41A') + $cidade, envio: true, permissoes: CIDADES, banco: $existe());
exigir(isset($r['erros']['D020_Codigo_IBGE']) && !str_contains(implode(' ', $banco->passos), 'INSERT'), 'o IBGE só aceita números: ' . $texto($r));

// A transportadora 0 das cidades antigas não trava a gravação, e a escolha não depende da C029 de Transportadoras.
[, $r] = pedirJson('fis', 'cidades', 'form', post: array('D020_D022_Id' => '0') + $cidade, envio: true, permissoes: CIDADES, banco: (new BancoFalso(array(array('existe' => '1'))))->quando('FROM D022', array()));
exigir(($r['ok'] ?? null) === true, 'a cidade com transportadora 0 grava: ' . $texto($r));

// O legado não exclui cidade (fis005GridCidades não tem a coluna excluirLinha).
[, $r, $banco] = pedirJson('fis', 'cidades', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: CIDADES);
exigir(($r['ok'] ?? null) !== true && !str_contains(implode(' ', $banco->passos), 'DELETE'), 'a cidade não se exclui: ' . $texto($r));

// Os bairros, na ficha da cidade.
$base = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM D139', array(array('D139_Id' => '5', 'D139_D020_Id' => '2', 'D139_Bairro' => 'CENTRO')))
    ->quando('FROM D020', array(array('D020_Id' => '2', 'D020_Nome_Cidade' => 'CURITIBA')));
[, $ficha] = pedirJson('fis', 'cidades', 'form', 'acaoId=2', permissoes: CIDADES, banco: $base());
exigir(($ficha['filhas'][0]['rota'] ?? '') === '/fx/fis/cidades/filha/bairros/2/', 'a ficha leva os bairros: ' . $texto($ficha['filhas'] ?? null));
[, $lista] = pedirJson('fis', 'cidades', 'filha/bairros/2', permissoes: CIDADES, banco: $base());
exigir(($lista['incluir']['permitido'] ?? null) === true, 'a lista deixa incluir bairro: ' . $texto($lista['incluir'] ?? $lista));
[, $novo] = pedirJson('fis', 'cidades', 'filha/bairros/2/form', permissoes: CIDADES, banco: $base());
exigir(($novo['gravar']['permitido'] ?? null) === true, 'o bairro novo deixa gravar: ' . $texto($novo['gravar'] ?? $novo));
[, $r, $banco] = pedirJson('fis', 'cidades', 'filha/bairros/2/comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: CIDADES, banco: $base()->quando('INFORMATION_SCHEMA', array())->quando('SELECT 1 FROM D139', array(array('1' => '1'))));
exigir(in_array('DELETE FROM D139 WHERE D139_Id = 5', $banco->passos, true), 'o bairro se exclui: ' . $texto(array($r, $banco->passos)));
[, $r, $banco] = pedirJson('fis', 'cidades', 'filha/bairros/2/form', post: array('D139_Bairro' => 'BATEL', 'D139_D084_Id' => ''), envio: true, permissoes: CIDADES, banco: $base());
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D139 ') && str_contains($banco->passos[0], 'D139_D020_Id'), 'o bairro grava preso à cidade: ' . $texto(array($r, $banco->passos)));
[, $r] = pedirJson('fis', 'cidades', 'filha/bairros/2/form', post: array('D139_Bairro' => '', 'D139_D084_Id' => ''), envio: true, permissoes: CIDADES, banco: $base());
exigir(isset($r['erros']['D139_Bairro']), 'o bairro exige o nome (D139.php:2): ' . $texto($r));
[, $r, $banco] = pedirJson('fis', 'bairros', 'form', post: array('D139_Bairro' => 'SOLTO', 'D139_D084_Id' => ''), envio: true, permissoes: CIDADES);
exigir(($r['ok'] ?? null) === false && !str_contains(implode(' ', $banco->passos), 'INSERT'), 'bairro sem cidade não grava: ' . $texto($r));

// O menu sai de backend/menu/entradas.php (docs/adr/0024): Cidades abre a tela nova, com a C029 45.
$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$vistas = \hardness\fxEntradasDoPerfil($fonte, array('permissoes' => array(45 => true), 'usuario' => 7));
$cidades = null;
foreach ($vistas as $entrada) {
    if (($entrada['grupo'] ?? '') === 'Fiscal' && ($entrada['nome'] ?? '') === 'Cidades') {
        $cidades = $entrada;
    }
}
exigir(is_array($cidades) && ($cidades['tela'] ?? '') === 'fis/cidades' && ($cidades['c029'] ?? null) === 45 && ($cidades['codigo'] ?? '') === 'CID' && !isset($cidades['legado']), 'o menu Cidades abre a tela nova: ' . $texto($cidades));
$sem = array();
foreach (\hardness\fxEntradasDoPerfil($fonte, array('permissoes' => array(14 => true), 'usuario' => 7)) as $entrada) {
    $sem[] = $entrada['grupo'] . '|' . $entrada['nome'];
}
exigir(!in_array('Fiscal|Cidades', $sem, true), 'sem a permissao o menu nao mostra');
$achar = static fn (): ?string => null;
foreach (array('CID', 'FIS005') as $codigo) {
    $foi = Ir::resolver($vistas, $codigo, $achar);
    exigir(($foi['dados']['tela'] ?? '') === 'fis/cidades', 'o Ir para ' . $codigo . ' abre Cidades: ' . $texto($foi['dados'] ?? null));
}

echo "ok\n";
