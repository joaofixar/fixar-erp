<?php
namespace hardness;

// O menu do perfil em JSON (GET /fx/menu), o mesmo que o Hardness desenha (docs/adr/0024).
// É o contrato do shell quando ele deixar de ler o #barra (ticket 17). Sem sessão, 401.

foreach (array('/backend/autoload.php', dirname(__DIR__) . '/autoload.php') as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}
require_once __DIR__ . '/menu.php';

use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Rota\Tela;
use Fx\Framework\Seguranca\Acesso;
use Fx\Framework\Seguranca\Permissoes;
use Fx\Framework\Seguranca\Sessao;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// O prazo de inatividade do Hardness: renova o relógio, ou tira a sessão vencida.
Sessao::manterNoLegado($_SESSION, time());
$sessao = Sessao::doLegado($_SESSION);
if (!$sessao->temEmpresa()) {
    http_response_code(401);
    echo json_encode(array('erro' => Tela::SEM_SESSAO), JSON_UNESCAPED_UNICODE);
    return;
}

$configuracao = Configuracao::doAmbiente(getenv());
$banco = $configuracao !== null ? $configuracao->conectar() : null;
$linhaUsuario = array();
if ($banco !== null && $sessao->usuario > 0) {
    $linhas = $banco->consultar('SELECT C007_Usuario_Suporte, C007_Flag_Vendedor FROM C007 WHERE C007_Id = ' . $sessao->usuario);
    $linhaUsuario = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
}

// O $g que o fxMenuDoShell lê no Hardness, montado da sessão e da base.
$g = array(
    'usuarioAtual' => $sessao->usuario,
    'perfilUsuario' => $sessao->perfil,
    'empresaAtual' => $sessao->empresa,
    'nivelAlcada' => $sessao->alcada,
    'isRoot' => Acesso::administrador($banco, $sessao->usuario),
    'c029Ids' => array_fill_keys(Permissoes::doPerfil($banco, $sessao->perfil, $sessao->usuario), true),
    'C007' => $linhaUsuario,
);

echo json_encode(fxMenuEmJson(fxMenuDoShell(array(), $g), fxEntradasDoMenu()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
