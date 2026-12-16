<?php
// O menu sai de backend/menu/entradas.php (docs/adr/0024): o filtro por perfil, a tela do framework
// aberta do jeito padrão, o hook do Hardness e o JSON da rota /fx/menu.
namespace hardness;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/backend/publico/menu.php';

function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

function exigir($ok, $mensagem)
{
    if (!$ok) {
        falhar($mensagem);
    }
}

// A fonte: cada entrada tem grupo, nome e um destino só.
$entradas = fxEntradasDoMenu();
exigir(count($entradas) > 90, 'a fonte tem as entradas do menu');
$vistas = array();
foreach ($entradas as $entrada) {
    $chave = ($entrada['grupo'] ?? '') . '|' . ($entrada['nome'] ?? '');
    exigir(isset($entrada['grupo'], $entrada['nome']), 'a entrada tem grupo e nome: ' . $chave);
    exigir(isset($entrada['tela']) !== isset($entrada['legado']), 'a entrada tem um destino só: ' . $chave);
    exigir(!isset($entrada['tela']) || preg_match('#^[a-z0-9]+/[a-z0-9]+$#', $entrada['tela']) === 1, 'a tela e modulo/tela: ' . $chave);
    exigir(!isset($vistas[$chave]), 'a entrada nao se repete: ' . $chave);
    $vistas[$chave] = true;
}

// O cadastro de quem está na sessão abre pelo flutuante do shell (ADR 0033): nenhuma entrada leva
// à tela cad/usuario, então ele também não aparece na paleta, que lista o menu.
exigir(
    array_filter($entradas, static fn ($e) => ($e['tela'] ?? '') === 'cad/usuario') === array(),
    'o cadastro do próprio usuário saiu do menu'
);

// O filtro: c029 (uma, ou qualquer de uma lista), alçada e usuário; sem c029, aparece sempre.
$teste = array(
    array('grupo' => 'A', 'nome' => 'Sempre', 'legado' => 'a();'),
    array('grupo' => 'A', 'nome' => 'Com 5', 'c029' => 5, 'atalho' => 'F9', 'legado' => 'b();'),
    array('grupo' => 'B', 'nome' => 'Com 7 ou 8', 'c029' => array(7, 8), 'legado' => 'c();'),
    array('grupo' => 'B', 'nome' => 'Diretor', 'alcada' => 4, 'legado' => 'd();'),
    array('grupo' => 'C', 'nome' => 'Root', 'c029' => 5, 'usuario' => 63, 'tela' => 'cad/clientes'),
);
exigir(
    fxMenuDoPerfil($teste, array('permissoes' => array(), 'usuario' => 7, 'nivel' => 0)) === array('A' => array('Sempre' => 'a();')),
    'sem permissao so aparece o que nao pede nenhuma, e grupo vazio some'
);
$tudo = fxMenuDoPerfil($teste, array('permissoes' => array(5 => true, 8 => true), 'usuario' => 63, 'nivel' => 4));
exigir(array_keys($tudo) === array('A', 'B', 'C'), 'os grupos na ordem da fonte');
exigir($tudo['A']['Com 5'] === array('(F9)', 'b();'), 'o atalho vai como no Hardness');
exigir(isset($tudo['B']['Com 7 ou 8']), 'a lista libera com qualquer uma');
exigir(isset($tudo['B']['Diretor']) && isset($tudo['C']['Root']), 'a alcada e o usuario liberam');
$outro = fxMenuDoPerfil($teste, array('permissoes' => array(5 => true), 'usuario' => 7, 'nivel' => 2));
exigir(!isset($outro['B']) && !isset($outro['C']), 'sem a alcada, sem o usuario e sem a permissao da lista, nao aparece');

// O vendedor de fato (C007_Flag_Vendedor V) só vê as entradas doVendedor, mesmo com a permissão das outras.
$comVendedor = array_merge($teste, array(
    array('grupo' => 'D', 'nome' => 'Clientes', 'c029' => 5, 'doVendedor' => true, 'tela' => 'cad/clientes'),
    array('grupo' => 'D', 'nome' => 'Config', 'c029' => 5, 'legado' => 'e();'),
));
$soDoVendedor = fxMenuDoPerfil($comVendedor, array('permissoes' => array(5 => true), 'usuario' => 7, 'nivel' => 2, 'vendedor' => 'V'));
exigir(array_keys($soDoVendedor) === array('D') && array_keys($soDoVendedor['D']) === array('Clientes'), 'o vendedor de fato so ve o que e dele: ' . json_encode($soDoVendedor));
exigir(isset(fxMenuDoPerfil($comVendedor, array('permissoes' => array(5 => true), 'usuario' => 7, 'nivel' => 2, 'vendedor' => 'S'))['D']['Config']), 'o supervisor ve');
$doVendedor = fxMenuDoShell(array(), array('c029Ids' => array(1 => true, 5 => true, 14 => true, 35 => true), 'usuarioAtual' => 7, 'C007' => array('C007_Flag_Vendedor' => 'V')));
exigir(array_keys($doVendedor) === array('Cadastros', 'Vendas') && array_keys($doVendedor['Cadastros']) === array('Clientes')
    && array_keys($doVendedor['Vendas']) === array('Orçamentos', 'Pedidos'), 'o vendedor de fato fica so com Clientes, Orcamentos e Pedidos, sem Apps: ' . json_encode($doVendedor));

// A rota da tela: o vendedor de fato só abre as telas dele e a de apoio do shell.
$fonteReal = fxEntradasDoMenu();
exigir(fxTelaDoVendedor($fonteReal, 'cad', 'clientes') && fxTelaDoVendedor($fonteReal, 'ven', 'crm') && fxTelaDoVendedor($fonteReal, 'ven', 'pedidos') && fxTelaDoVendedor($fonteReal, 'cad', 'usuario') && fxTelaDoVendedor($fonteReal, 'etc', 'notificacoes'), 'clientes, orcamentos, o usuario e o sino abrem');
exigir(!fxTelaDoVendedor($fonteReal, 'cad', 'produtos') && !fxTelaDoVendedor($fonteReal, 'cad', 'fornecedores') && !fxTelaDoVendedor($fonteReal, 'fin', 'receber'), 'produtos, fornecedores e receber nao abrem');

// A tela do framework vira o abrirJanela padrão; o título é o nome sem o recuo.
exigir(
    fxAcaoDaTela(array('nome' => '&nbsp;&nbsp;> Certificados', 'tela' => 'cad/cad007'))
        === "abrirJanela(event, divIdRootAberto(), '', menuId('cad007'), 'Certificados', '.: Certificados :.', '/fx/cad/cad007/', '', 'auto', false, 'center');",
    'a tela abre do jeito padrao'
);
exigir(
    fxAcaoDaTela(array('nome' => 'Orçamentos e pedidos', 'tela' => 'ven/crm', 'cheia' => true))
        === "abrirJanela(event, divIdRootAberto(), '', menuId('crm'), 'Orçamentos e pedidos', '.: Orçamentos e pedidos :.', '/fx/ven/crm/', '', 'full', false, 'topleft', false);",
    'a tela cheia ocupa a area'
);

// O hook do Hardness não usa mais o menu que recebe: monta da fonte, com os extras.
$doShell = fxMenuDoShell(array('Velho' => array('Item' => 'x')), array('c029Ids' => array(1 => true), 'usuarioAtual' => 7));
exigir(!isset($doShell['Velho']) && isset($doShell['Cadastros']['Clientes']), 'o fxMenuDoShell monta da fonte nova');
exigir(isset($doShell['Apps']['Reforma Tributária']), 'os extras continuam');

// O JSON da rota: a tela do framework vai como tela; o resto, como ação.
$json = fxMenuEmJson($doShell, $entradas);
exigir($json['grupos'][0]['nome'] === 'Cadastros', 'o primeiro grupo e Cadastros');
exigir(
    $json['grupos'][0]['entradas'][0] === array('nome' => 'Clientes', 'atalho' => 'F2', 'codigo' => 'CLI', 'tela' => 'cad/clientes', 'cheia' => false),
    'Clientes vai como tela, com o F2 e o código'
);
$apps = array_values(array_filter($json['grupos'], static fn ($g) => $g['nome'] === 'Apps'))[0];
exigir(str_starts_with($apps['entradas'][0]['acao'], 'window.open('), 'o extra vai como acao');
exigir(!isset($apps['entradas'][0]['codigo']), 'o extra fora da fonte fica sem código');

// O código de transação (ADR 0048): toda entrada tem um, de três letras, sem repetir, e nenhum
// sinônimo ou código de aba repete um código.
$codigos = array();
foreach ($entradas as $entrada) {
    $codigo = (string) ($entrada['codigo'] ?? '');
    exigir(preg_match('/^[A-Z]{3}$/', $codigo) === 1, 'a entrada tem código de três letras: ' . $entrada['nome']);
    exigir(!isset($codigos[$codigo]), 'o código não se repete: ' . $codigo);
    $codigos[$codigo] = true;
}
foreach ($entradas as $entrada) {
    foreach (array_merge($entrada['sinonimos'] ?? array(), array_keys($entrada['codigosDasAbas'] ?? array())) as $outro) {
        exigir(preg_match('/^[A-Z][A-Z0-9]{2,9}$/', $outro) === 1 && !isset($codigos[$outro]), 'o sinônimo é único: ' . $outro);
        $codigos[$outro] = true;
    }
}

// A rota existe na configuração do nginx (docs/adr/0035).
$nginx = (string) file_get_contents(dirname(__DIR__) . '/infra/docker/php/nginx.conf');
exigir(str_contains($nginx, "location ~ ^/fx/menu/?$ {\n            rewrite ^ /fx/menu-do-perfil.php last;"), 'a rota /fx/menu esta no nginx');

echo "O menu sai da fonte única.\n";
