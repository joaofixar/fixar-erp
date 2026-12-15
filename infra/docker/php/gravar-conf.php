<?php

$banco = getenv('MARIADB_DATABASE') ?: 'fixar';
$usuario = getenv('MARIADB_USER') ?: 'fixar';
$senha = getenv('MARIADB_PASSWORD') ?: '';
$host = getenv('DB_HOST') ?: 'db';

$confUsuario = <<<'PHP'
<?php
namespace hardness;
$origem = $_SERVER['HTTP_HOST'] ?? 'localhost';
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$esquema = $https ? 'https' : 'http';
$confUsuario = array(
    'dbDatabase' => %s,
    'dbHost' => %s,
    'dbUser' => %s,
    'dbPass' => %s,
    'pathRaiz' => '/var/www/html/hardness3/',
    'urlRaiz' => $esquema . '://' . $origem . '/hardness3/',
);
PHP;

$gravouConf = file_put_contents(
    '/var/www/html/hardness3/bibliotecas/confUsuario.php',
    sprintf($confUsuario, var_export($banco, true), var_export($host, true), var_export($usuario, true), var_export($senha, true))
);
if ($gravouConf === false) {
    fwrite(STDERR, "Não gravou confUsuario.php\n");
    exit(1);
}

$sys = <<<'PHP'
<?php
$sys = array(
    'nomeEmpresa' => 'Fixar',
    'dominio' => 'localhost',
    'dbDatabase' => %s,
    'dbHost' => %s,
    'dbUser' => %s,
    'dbPass' => %s,
);
PHP;

$gravouSys = file_put_contents(
    '/var/www/html/hardness3/ide/sysConfig.php',
    sprintf($sys, var_export($banco, true), var_export($host, true), var_export($usuario, true), var_export($senha, true))
);
if ($gravouSys === false) {
    fwrite(STDERR, "Não gravou sysConfig.php\n");
    exit(1);
}

// A fila de transmissão da NF-e (serviço nfe, scripts/queueNF). Ela conecta no banco
// `global` (a Q001) e troca para o banco da empresa de cada nota. O certificado A1 vem
// do cadastro de Empresas (C004_Localizacao_Certificados), não daqui.
$fila = <<<'PHP'
<?php
namespace hardness;
$confUsuario = array(
    'dbDatabase' => 'global',
    'dbHost' => %s,
    'dbUser' => %s,
    'dbPass' => %s,
    'pathRaiz' => '/var/www/html/hardness3/',
    'urlRaiz' => '',
);
// O XML, o DANFE e o log ficam nos dados da empresa: dados_usuarios/<banco>/nfe.
$diretorioNFe_ = 'dados_usuarios/[[DB]]/nfe';
// O certificado da própria Hardness (reserva quando a empresa não tem PEM). Não temos.
$certificadoHardness = '';
PHP;

$gravouFila = file_put_contents(
    '/var/www/html/hardness3/scripts/queueNF/conf.php',
    sprintf($fila, var_export($host, true), var_export($usuario, true), var_export($senha, true))
);
if ($gravouFila === false) {
    fwrite(STDERR, "Não gravou scripts/queueNF/conf.php\n");
    exit(1);
}
