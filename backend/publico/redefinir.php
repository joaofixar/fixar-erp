<?php

// A senha nova pelo link de Esqueci a senha (POST JSON {token, nova, confirmacao}, docs/adr/0072). Responde
// {ok, mensagem}, {ok: false, erros: {nova, confirmacao}} ou {ok: false, geral}. Não abre sessão.

foreach (array('/backend/autoload.php', dirname(__DIR__) . '/autoload.php') as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}

use Fx\Dominio\Usuario\Recuperacao;
use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Rota\Origem;
use Fx\Framework\Seguranca\TrocaDeSenha;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$recusa = ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ? array(405, TrocaDeSenha::FALHA) : null;
$deOrigem = Origem::recusa($_SERVER);
$recusa ??= $deOrigem !== null ? array(403, $deOrigem) : null;
$banco = $recusa === null ? Configuracao::doAmbiente(getenv())?->conectar() : null;
if ($recusa === null && $banco === null) {
    $recusa = array(503, TrocaDeSenha::FALHA);
}
if ($recusa !== null) {
    http_response_code($recusa[0]);
    echo json_encode(array('ok' => false, 'geral' => $recusa[1]), JSON_UNESCAPED_UNICODE);
    exit;
}

$corpo = json_decode((string) file_get_contents('php://input'), true);
$r = Recuperacao::redefinir($banco, is_array($corpo) ? $corpo : array(), time(), (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
echo json_encode($r['ok'] ? array('ok' => true, 'mensagem' => Recuperacao::TROCADA) : $r, JSON_UNESCAPED_UNICODE);
if ($r['ok']) {
    fastcgi_finish_request();
    Recuperacao::avisar($banco, $r['usuario']);
}
