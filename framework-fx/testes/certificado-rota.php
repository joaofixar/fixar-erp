<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Rota\Certificado;

function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

function exigir($ok, $mensagem)
{
    if (!$ok) {
        falhar($mensagem);
    }
}

$anonimo = Certificado::atender(false);
exigir($anonimo['status'] === 302, 'sem empresa responde como o login');
exigir($anonimo['destino'] === '/login', 'sem empresa vai para /login');
exigir(strpos($anonimo['corpo'], 'T140_') === false, 'sem empresa a grade nao abre');

$logado = Certificado::atender(true);
exigir($logado['status'] === 200, 'com empresa a grade responde 200');
exigir(strpos($logado['corpo'], 'Certificadora') !== false, 'a grade mostra a coluna');
exigir(strpos($logado['corpo'], 'abrirJanela(') !== false, 'a grade emite o comando da janela');
exigir(strpos($logado['corpo'], 'LIMIT 0, 20') === false, 'o html nao executa o sql');
