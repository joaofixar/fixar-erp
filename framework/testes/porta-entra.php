<?php

// A porta pergunta a empresa quando há mais de uma e, com a transação no endereço, retoma
// a autorização. A conexão é o banco falso. A recusa é a da sessão.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Seguranca\Porta;
use Fx\Framework\Seguranca\Sessao;

$naQuarta = (new DateTimeImmutable('2026-12-09 10:00:00', new DateTimeZone('America/Fortaleza')))->getTimestamp();
$hash = password_hash('segredo', PASSWORD_BCRYPT);

function conta(array $empresas): BancoFalso
{
    global $hash;
    return (new BancoFalso())
        ->quando('FROM C007', array(array(
            'C007_Id' => '7',
            'C007_Senha' => $hash,
            'C007_Ativo' => 'S',
            'C007_IP_Acesso' => '',
            'C007_Nome' => 'Ana',
        )))
        ->quando('FROM C019', $empresas);
}

$uma = array(array(
    'C019_C004_Id' => '1',
    'C019_C021_Id' => '57',
    'C019_Ordem_Empresa' => '1',
    'C004_Id' => '1',
    'C004_Ordem_Empresa' => '1',
    'C004_Flag_Ativo' => 'S',
    'C004_Nome_Empresa' => 'Fixar',
));
$duas = array(
    $uma[0],
    array(
        'C019_C004_Id' => '2',
        'C019_C021_Id' => '8',
        'C019_Ordem_Empresa' => '2',
        'C004_Id' => '2',
        'C004_Ordem_Empresa' => '2',
        'C004_Flag_Ativo' => 'S',
        'C004_Nome_Empresa' => 'Filial',
    ),
);

$direto = Porta::entrar(conta($uma), 'ana', 'segredo', $naQuarta, '127.0.0.1', null, '', array());
exigir(isset($direto['sessao']) && $direto['sessao'] instanceof Sessao, 'uma empresa abre a sessao');
exigir($direto['destino'] === '/fixar/erp/', 'sem transacao o destino e o shell');
exigir($direto['sessao']->empresa === 1, 'a unica empresa e a da sessao');

$pergunta = Porta::entrar(conta($duas), 'ana', 'segredo', $naQuarta, '127.0.0.1', null, '', array());
exigir(!isset($pergunta['sessao']), 'mais de uma empresa nao abre a sessao antes da escolha');
exigir($pergunta['empresas'] === array(
    array('id' => 1, 'nome' => 'Fixar'),
    array('id' => 2, 'nome' => 'Filial'),
), 'a pagina recebe as empresas ativas');

$escolhida = Porta::entrar(conta($duas), 'ana', 'segredo', $naQuarta, '127.0.0.1', 2, '', array());
exigir(isset($escolhida['sessao']) && $escolhida['sessao']->empresa === 2, 'a empresa escolhida abre a sessao');

$senha = Porta::entrar(conta($uma), 'ana', 'errada', $naQuarta, '127.0.0.1', null, '', array());
exigir(($senha['recusa'] ?? '') === 'Login ou senha inválidos.', 'a recusa da senha e a da sessao');

$tx = 'abcdefghijklmnopqrst';
$cookie = str_repeat('a', 32);
$retoma = Porta::entrar(conta($uma), 'ana', 'segredo', $naQuarta, '127.0.0.1', null, $tx, array(
    '__Host-hrd_oauth_' . $tx => $cookie,
));
exigir(
    ($retoma['destino'] ?? '') === '/gerencial/mcp/outro/McpOAuthAuthorizationResume/?ajax=true&tx=' . $tx,
    'a transacao no endereco, com o cookie, retoma a autorizacao'
);

$semCookie = Porta::entrar(conta($uma), 'ana', 'segredo', $naQuarta, '127.0.0.1', null, $tx, array());
exigir(($semCookie['destino'] ?? '') === '/fixar/erp/', 'transacao sem o cookie abre o shell');

$sessao = array();
$direto['sessao']->gravarNa($sessao, 'fixar');
exigir($sessao['Empresa_Atual'] === '1' && $sessao['Banco_Dados'] === 'fixar', 'a sessao gravada leva a empresa e o banco');
exigir($sessao['tempoDeslogarInatividade'] === 2400, 'o limite de inatividade fica na chave que o shell le');
