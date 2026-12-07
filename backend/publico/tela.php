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

use Fx\Framework\Banco\Mysqli as BancoMysqli;
use Fx\Framework\Rota\Tela;
use Fx\Framework\Seguranca\Permissoes;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$temEmpresa = !empty($_SESSION['Empresa_Atual']);
// O Hardness guarda a conexão da base e os arquivos dela; o fx só lê dali.
$raiz = dirname(__DIR__) . '/hardness3';
$banco = null;
$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
$modulo = (string) ($_GET['modulo'] ?? '');
$tela = (string) ($_GET['tela'] ?? '');
$nomeBanco = '';

if ($temEmpresa && is_file($raiz . '/bibliotecas/confUsuario.php')) {
    require $raiz . '/bibliotecas/confUsuario.php';
    if (
        isset($confUsuario['dbHost'], $confUsuario['dbUser'], $confUsuario['dbPass'], $confUsuario['dbDatabase'])
        && class_exists('mysqli')
    ) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conexao = @new mysqli(
            (string) $confUsuario['dbHost'],
            (string) $confUsuario['dbUser'],
            (string) $confUsuario['dbPass'],
            (string) $confUsuario['dbDatabase']
        );
        if ($conexao->connect_errno === 0) {
            $conexao->set_charset('utf8mb4');
            $banco = new BancoMysqli($conexao);
            $nomeBanco = (string) $confUsuario['dbDatabase'];
        }
    }
}

$perfil = isset($_SESSION['Perfil_Usuario']) ? (int) $_SESSION['Perfil_Usuario'] : 0;
$usuario = isset($_SESSION['Usuario_Atual']) ? (int) $_SESSION['Usuario_Atual'] : 0;
$permissoes = Permissoes::doPerfil($banco, $perfil, $usuario);

$diretorioDados = '';
$diretorioPilha = '';
$diretorioEntregas = '';
$telaConhecida = preg_match('/^[a-z0-9]+$/', $modulo) === 1 && preg_match('/^[a-z0-9]+$/', $tela) === 1;
if ($nomeBanco !== '' && preg_match('/^[A-Za-z0-9_]+$/', $nomeBanco) === 1 && $telaConhecida) {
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

$empresa = (int) ($_SESSION['Empresa_Atual'] ?? 0);
$hardness = array(
    'C031' => array(),
    'empresaAtual' => $empresa,
    'usuarioAtual' => $usuario,
    'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    'nivelAlcada' => (int) ($_SESSION['nivelAlcadaUsuarioSistema'] ?? 0),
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
