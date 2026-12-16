<?php
namespace hardness;

// O Ir para da bancada em JSON (GET /fx/ir/?q=VEN 174688, ADR 0048). Só vê as entradas do menu do
// perfil, e o registro só abre se a lista da tela o mostraria (Base::registroDoNumero). Sem sessão, 401.

foreach (array('/backend/autoload.php', dirname(__DIR__) . '/autoload.php') as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}
require_once __DIR__ . '/menu.php';

use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Contexto;
use Fx\Framework\Rota\Ir;
use Fx\Framework\Rota\Tela;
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
// A consulta só lê: a sessão não fica presa enquanto a base responde.
session_write_close();
if (!$sessao->temEmpresa()) {
    http_response_code(401);
    echo json_encode(array('erro' => Tela::SEM_SESSAO), JSON_UNESCAPED_UNICODE);
    return;
}

$configuracao = Configuracao::doAmbiente(getenv());
$banco = $configuracao !== null ? $configuracao->conectar() : null;
$linhaUsuario = array();
$c031 = array();
if ($banco !== null) {
    if ($sessao->usuario > 0) {
        $linhas = $banco->consultar('SELECT C007_Usuario_Suporte, C007_Flag_Vendedor FROM C007 WHERE C007_Id = ' . $sessao->usuario);
        $linhaUsuario = is_array($linhas) && isset($linhas[0]) ? $linhas[0] : array();
    }
    $configuracoes = $banco->consultar('SELECT C031_Campo, C031_Valor FROM C031 WHERE C031_C004_Id = ' . $sessao->empresa);
    foreach (is_array($configuracoes) ? $configuracoes : array() as $linha) {
        $c031[(string) $linha['C031_Campo']] = (string) $linha['C031_Valor'];
    }
}
$permissoes = Permissoes::doPerfil($banco, $sessao->perfil, $sessao->usuario);
$acesso = fxAcessoDoShell(array(
    'usuarioAtual' => $sessao->usuario,
    'empresaAtual' => $sessao->empresa,
    'nivelAlcada' => $sessao->alcada,
    'c029Ids' => array_fill_keys($permissoes, true),
    'C007' => $linhaUsuario,
));
$contexto = new Contexto(
    banco: $banco,
    permissoes: $permissoes,
    empresa: $sessao->empresa,
    usuario: $sessao->usuario,
    perfil: $sessao->perfil,
    configuracoes: $c031,
    alcada: $sessao->alcada,
);

$achar = static function (string $rota, string $numero, string $aba) use ($contexto): ?string {
    [$modulo, $nome] = explode('/', $rota) + array('', '');
    $classe = Tela::classe($modulo, $nome);
    if ($classe === null) {
        return null;
    }
    $tela = new $classe();
    $permissao = $tela->permissao();
    if ($permissao !== null && !$contexto->pode($permissao)) {
        return null;
    }
    return $tela->registroDoNumero($contexto, $numero, $aba);
};

$resposta = Ir::resolver(fxEntradasDoPerfil(fxEntradasDoMenu(), $acesso), (string) ($_GET['q'] ?? ''), $achar);
http_response_code($resposta['status']);
echo json_encode($resposta['dados'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
