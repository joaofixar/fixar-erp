<?php

// A troca pela janela da senha vencida (docs/adr/0072): o nginx traz para cá o POST que a página logada manda a
// /sistema/funcoes/senha/alterar/, do Hardness.

foreach (array('/backend/autoload.php', dirname(__DIR__) . '/autoload.php') as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}

use Fx\Dominio\Usuario\JanelaDaSenha;
use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Contexto;
use Fx\Framework\Rota\Origem;
use Fx\Framework\Rota\Tela;
use Fx\Framework\Seguranca\Sessao;
use Fx\Framework\Seguranca\TrocaDeSenha;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// A janela lê {code, data} e só mostra o motivo no 200.
$recusar = static function (string $motivo): never {
    echo json_encode(array('code' => false, 'data' => array($motivo)), JSON_UNESCAPED_UNICODE);
    exit;
};
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $recusar(TrocaDeSenha::FALHA);
}
$deOrigem = Origem::recusa($_SERVER);
if ($deOrigem !== null) {
    $recusar($deOrigem);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
Sessao::manterNoLegado($_SESSION, time());
$sessao = Sessao::doLegado($_SESSION);
// O envio do aviso não segura as outras telas da pessoa.
session_write_close();
if (!$sessao->temEmpresa()) {
    $recusar(Tela::SEM_SESSAO);
}
$configuracao = Configuracao::doAmbiente(getenv());
$banco = $configuracao?->conectar();
if ($banco === null) {
    $recusar(TrocaDeSenha::FALHA);
}

$raiz = dirname(__DIR__) . '/hardness3';
$dados = $raiz . '/dados_usuarios/' . $configuracao->nome . '/personalizacaoConf/';
$prazo = JanelaDaSenha::prazo(array($raiz . '/configuracoes/_GLOBAL.php', $dados . 'GLOBAL-ini.php', $dados . $sessao->empresa . 'GLOBAL-ini.php'));
$contexto = new Contexto(banco: $banco, empresa: $sessao->empresa, usuario: $sessao->usuario, perfil: $sessao->perfil, ip: (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
echo json_encode(JanelaDaSenha::alterar($contexto, $_POST, $prazo, new \DateTimeImmutable('today')), JSON_UNESCAPED_UNICODE);
