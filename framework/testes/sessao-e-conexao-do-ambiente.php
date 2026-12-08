<?php

// A sessão que o Hardness grava, lida por Seguranca\Sessao, e a conexão pelas variáveis FX_DB_* (ADR 0023).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Banco\Configuracao;
use Fx\Framework\Seguranca\Sessao;

// A sessão do legado guarda tudo como texto.
$sessao = Sessao::doLegado(array(
    'Empresa_Atual' => '1',
    'Usuario_Atual' => '7',
    'Perfil_Usuario' => '57',
    'nivelAlcadaUsuarioSistema' => '3',
));
exigir($sessao->temEmpresa(), 'com Empresa_Atual ha empresa');
exigir(
    array($sessao->empresa, $sessao->usuario, $sessao->perfil, $sessao->alcada) === array(1, 7, 57, 3),
    'empresa, usuario, perfil e alcada vem da sessao'
);

// Sem login, ou com a empresa vazia, não há empresa e nada vem preenchido.
$vazia = Sessao::doLegado(array());
exigir(!$vazia->temEmpresa(), 'sessao vazia nao tem empresa');
exigir(array($vazia->empresa, $vazia->usuario, $vazia->perfil, $vazia->alcada) === array(0, 0, 0, 0), 'sessao vazia zera tudo');
exigir(!Sessao::doLegado(array('Empresa_Atual' => '', 'Usuario_Atual' => '7'))->temEmpresa(), 'empresa vazia nao e empresa');
exigir(!Sessao::doLegado(array('Empresa_Atual' => '0'))->temEmpresa(), 'empresa 0 nao e empresa');

// A conexão vem das quatro variáveis; faltando uma, não há conexão.
$ambiente = array('FX_DB_HOST' => 'db', 'FX_DB_NOME' => 'fixar', 'FX_DB_USUARIO' => 'fixar', 'FX_DB_SENHA' => 'segredo');
$configuracao = Configuracao::doAmbiente($ambiente);
exigir($configuracao !== null, 'as quatro variaveis dao a configuracao');
exigir(
    array($configuracao->host, $configuracao->nome, $configuracao->usuario, $configuracao->senha) === array('db', 'fixar', 'fixar', 'segredo'),
    'a configuracao guarda o que veio do ambiente'
);
foreach (array_keys($ambiente) as $falta) {
    $sem = $ambiente;
    unset($sem[$falta]);
    exigir(Configuracao::doAmbiente($sem) === null, "sem {$falta} nao ha conexao");
}
exigir(Configuracao::doAmbiente(array('FX_DB_NOME' => '') + $ambiente) === null, 'nome vazio nao e base');
// O nome vira pasta (dados_usuarios/{base}); fora do padrão, não serve.
exigir(Configuracao::doAmbiente(array('FX_DB_NOME' => '../x') + $ambiente) === null, 'nome fora do padrao nao e base');
// A senha pode ser vazia, como no MariaDB sem senha.
exigir(Configuracao::doAmbiente(array('FX_DB_SENHA' => '') + $ambiente) !== null, 'senha vazia vale');

// As duas subidas, a local e a do Coolify, passam as quatro variáveis ao serviço web.
foreach (array('docker-compose.yml', 'docker-compose.prod.yml') as $subida) {
    $texto = (string) file_get_contents(dirname(__DIR__, 2) . '/' . $subida);
    foreach (array_keys($ambiente) as $variavel) {
        exigir(str_contains($texto, $variavel . ':'), "{$subida} define {$variavel}");
    }
}

// O ponto de entrada não lê mais o $_SESSION nem o confUsuario.php do Hardness.
$entrada = (string) file_get_contents(dirname(__DIR__, 2) . '/backend/publico/tela.php');
exigir(!str_contains($entrada, "\$_SESSION['"), 'o tela.php nao le chave do $_SESSION');
exigir(!str_contains($entrada, 'confUsuario'), 'o tela.php nao le o confUsuario.php');
exigir(str_contains($entrada, 'Sessao::doLegado(') && str_contains($entrada, 'Configuracao::doAmbiente('), 'o tela.php usa Sessao e Configuracao');
