<?php

// Na base esta pasta é montada em /var/www/html/fx e o backend em /backend.
// No repositório o autoload fica uma pasta acima.
$autoload = array(
    '/backend/autoload.php',
    dirname(__DIR__) . '/autoload.php',
);
foreach ($autoload as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}

use Fx\Framework\Arquivo\R2;
use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Rota\Origem;
use Fx\Framework\Rota\Tela;
use Fx\Framework\Seguranca\Permissoes;
use Fx\Framework\Seguranca\Sessao;

// CSRF: envio que não veio de uma página do sistema para aqui, antes da sessão e do banco.
$recusaDeOrigem = Origem::recusa($_SERVER);
if ($recusaDeOrigem !== null) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(array('ok' => false, 'geral' => $recusaDeOrigem), JSON_UNESCAPED_UNICODE);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// A sessão é a do Hardness: a porta grava as chaves e doLegado lê (ADR 0023, ADR 0034).
// O prazo de inatividade do Hardness: renova o relógio, ou tira a sessão vencida.
Sessao::manterNoLegado($_SESSION, time());
$sessao = Sessao::doLegado($_SESSION);
$temEmpresa = $sessao->temEmpresa();
$empresa = $sessao->empresa;
$perfil = $sessao->perfil;
$usuario = $sessao->usuario;
// Os arquivos da base continuam na pasta do Hardness: é dado, não código.
$raiz = dirname(__DIR__) . '/hardness3';
$banco = null;
$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
$modulo = (string) ($_GET['modulo'] ?? '');
$tela = (string) ($_GET['tela'] ?? '');
$nomeBanco = '';

$configuracaoBanco = Configuracao::doAmbiente(getenv());
if ($temEmpresa && $configuracaoBanco !== null) {
    $banco = $configuracaoBanco->conectar();
    $nomeBanco = $banco !== null ? $configuracaoBanco->nome : '';
}

$permissoes = Permissoes::doPerfil($banco, $perfil, $usuario);

// O vendedor de fato (C007_Flag_Vendedor 'V') só abre as telas do menu dele, também pelo endereço direto.
if ($banco !== null && $usuario > 0) {
    $linhaDoVendedor = $banco->consultar('SELECT C007_Flag_Vendedor FROM C007 WHERE C007_Id = ' . (int) $usuario);
    if (is_array($linhaDoVendedor) && (string) ($linhaDoVendedor[0]['C007_Flag_Vendedor'] ?? '') === 'V') {
        require_once __DIR__ . '/menu.php';
        if (!\hardness\fxTelaDoVendedor(\hardness\fxEntradasDoMenu(), $modulo, $tela)) {
            http_response_code(403);
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            $semAcesso = \Fx\Framework\Servico\Json::SEM_ACESSO;
            if ((string) ($_GET['formato'] ?? '') === 'json' || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('erro' => $semAcesso), JSON_UNESCAPED_UNICODE);
            } else {
                header('Content-Type: text/plain; charset=utf-8');
                echo $semAcesso;
            }
            exit;
        }
    }
}

$diretorioDados = '';
$diretorioPilha = '';
$diretorioEntregas = '';
$telaConhecida = preg_match('/^[a-z0-9]+$/', $modulo) === 1 && preg_match('/^[a-z0-9]+$/', $tela) === 1;
if ($nomeBanco !== '' && $telaConhecida) {
    $diretorioDados = $raiz . '/dados_usuarios/' . $nomeBanco;
    if ($usuario > 0) {
        $baseFx = $diretorioDados . '/fx';
        $diretorioPilha = $baseFx . '/' . $modulo . '/' . $tela;
        $diretorioEntregas = $baseFx . '/' . $usuario . '/entregas';
    }
}

// Os arquivos enviados, pelo id do campo: só o que o PHP recebeu inteiro.
$arquivos = array();
foreach ($_FILES as $campoEnvio => $envioDoCampo) {
    if (is_string($campoEnvio) && is_array($envioDoCampo) && is_string($envioDoCampo['name'] ?? null)
        && (int) ($envioDoCampo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
        && is_uploaded_file((string) ($envioDoCampo['tmp_name'] ?? ''))) {
        $arquivos[$campoEnvio] = array('nome' => $envioDoCampo['name'], 'origem' => (string) $envioDoCampo['tmp_name']);
    }
}

$hardness = array(
    'C031' => array(),
    'empresaAtual' => $empresa,
    'usuarioAtual' => $usuario,
    'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    'nivelAlcada' => $sessao->alcada,
);
if ($banco !== null && $empresa > 0) {
    $configuracoes = $banco->consultar('SELECT C031_Campo, C031_Valor FROM C031 WHERE C031_C004_Id = ' . $empresa);
    foreach (is_array($configuracoes) ? $configuracoes : array() as $configuracao) {
        $hardness['C031'][(string) $configuracao['C031_Campo']] = (string) $configuracao['C031_Valor'];
    }
}

// O desktop novo pede os dados da tela em JSON pelo mesmo endereço (docs/adr/0020).
$formato = (string) ($_GET['formato'] ?? '') === 'json'
    || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') ? 'json' : '';
$envio = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

$resposta = Tela::atender(
    $temEmpresa,
    $banco,
    (string) ($_GET['caminho'] ?? ''),
    $query,
    $_POST,
    $permissoes,
    $modulo,
    $tela,
    $diretorioPilha,
    $perfil,
    $usuario,
    $hardness,
    $formato,
    $envio,
    $arquivos,
    $diretorioEntregas,
    $diretorioDados,
    // O bucket privado do ERP (o avatar, ADR 0032). Sem as FX_R2_*, a tela fica sem ele.
    R2::doAmbiente(getenv()),
);
http_response_code($resposta['status']);
if (isset($resposta['tipo'])) {
    header('Content-Type: ' . $resposta['tipo']);
    // Dado de tela não fica em cache de navegador nem de proxy.
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
}
if (isset($resposta['disposicao'])) {
    header('Content-Disposition: ' . $resposta['disposicao']);
}
if ($resposta['destino'] !== '') {
    header('Location: ' . $resposta['destino']);
}
echo $resposta['corpo'];
