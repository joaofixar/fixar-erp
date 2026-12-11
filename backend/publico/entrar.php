<?php

// A entrada da porta do dia a dia. O navegador manda login, senha e, quando há mais de
// uma empresa, a empresa. A resposta é a recusa da sessão, a lista de empresas ou o destino.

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

use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Rota\Origem;
use Fx\Framework\Seguranca\Porta;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(array('recusa' => 'Não foi possível entrar.'), JSON_UNESCAPED_UNICODE);
    exit;
}

$recusaDeOrigem = Origem::recusa($_SERVER);
if ($recusaDeOrigem !== null) {
    http_response_code(403);
    echo json_encode(array('recusa' => $recusaDeOrigem), JSON_UNESCAPED_UNICODE);
    exit;
}

$corpo = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($corpo)) {
    $corpo = $_POST;
}
$login = trim((string) ($corpo['login'] ?? ''));
$senha = (string) ($corpo['senha'] ?? '');
$empresa = null;
if (isset($corpo['empresa']) && $corpo['empresa'] !== '' && $corpo['empresa'] !== null) {
    $empresa = (int) $corpo['empresa'];
}
$transacao = trim((string) ($corpo['transacao'] ?? ''));

$configuracao = Configuracao::doAmbiente(getenv());
$conexao = $configuracao !== null ? $configuracao->conectar() : null;
if ($conexao === null) {
    http_response_code(503);
    echo json_encode(array('recusa' => 'Não foi possível entrar.'), JSON_UNESCAPED_UNICODE);
    exit;
}

$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

$resultado = Porta::entrar($conexao, $login, $senha, time(), $ip, $empresa, $transacao, $_COOKIE);
if (isset($resultado['recusa'])) {
    echo json_encode(array('recusa' => $resultado['recusa']), JSON_UNESCAPED_UNICODE);
    exit;
}
if (isset($resultado['empresas'])) {
    echo json_encode(array('empresas' => $resultado['empresas']), JSON_UNESCAPED_UNICODE);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION = array();
$resultado['sessao']->gravarNa($_SESSION, $configuracao->nome);
session_regenerate_id(true);
setcookie('liberacaoCreditoFlag', '2', 0, '/');

$mcp = dirname(__DIR__) . '/hardness3/mcp/autoload.php';
if (is_file($mcp)) {
    require_once $mcp;
    if (class_exists(\HardnessMcp\AdminUi\Security\CsrfGuard::class)) {
        \HardnessMcp\AdminUi\Security\CsrfGuard::regenerate();
    }
}

echo json_encode(array('destino' => $resultado['destino']), JSON_UNESCAPED_UNICODE);
