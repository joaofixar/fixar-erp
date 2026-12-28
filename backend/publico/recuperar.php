<?php

// Esqueci a senha (POST JSON {login}, docs/adr/0072). A resposta sai antes de procurar o login: o texto e a
// demora são os mesmos exista ou não a conta. O motivo de não enviar vai para o log.

foreach (array('/backend/autoload.php', dirname(__DIR__) . '/autoload.php') as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}

use Fx\Dominio\Usuario\Recuperacao;
use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Rota\Origem;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$recusa = ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ? array(405, 'Não foi possível enviar.') : null;
$deOrigem = Origem::recusa($_SERVER);
$recusa ??= $deOrigem !== null ? array(403, $deOrigem) : null;
$banco = $recusa === null ? Configuracao::doAmbiente(getenv())?->conectar() : null;
if ($recusa === null && $banco === null) {
    $recusa = array(503, 'Não foi possível enviar.');
}
if ($recusa !== null) {
    http_response_code($recusa[0]);
    echo json_encode(array('ok' => false, 'geral' => $recusa[1]), JSON_UNESCAPED_UNICODE);
    exit;
}

$corpo = json_decode((string) file_get_contents('php://input'), true);
$login = is_array($corpo) && is_string($corpo['login'] ?? null) ? $corpo['login'] : '';

echo json_encode(array('ok' => true, 'mensagem' => Recuperacao::RESPOSTA), JSON_UNESCAPED_UNICODE);
fastcgi_finish_request();

$motivo = Recuperacao::pedir($banco, $login, time(), (string) getenv('FX_URL'));
if ($motivo !== null) {
    error_log('fx senha: recuperação não enviada: ' . $motivo . ' ip=' . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? ''));
}
