<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Rota\Tela as Rota;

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

$anonimo = Rota::atender(false);
exigir($anonimo['status'] === 302, 'sem empresa responde como o login');
exigir($anonimo['destino'] === '/login', 'sem empresa vai para /login');
exigir(strpos($anonimo['corpo'], 'T140_') === false, 'sem empresa a grade nao abre');

$logado = Rota::atender(true);
exigir($logado['status'] === 200, 'com empresa a grade responde 200');
exigir(strpos($logado['corpo'], 'Certificadora') !== false, 'a grade mostra a coluna');
exigir(strpos($logado['corpo'], 'abrirJanela(') !== false, 'a grade emite o comando da janela');
exigir(strpos($logado['corpo'], 'class="divToScroll"') !== false, 'a grade fica em divToScroll');
exigir(strpos($logado['corpo'], 'class="gridFiltro') !== false, 'a grade traz o filtro');
exigir(strpos($logado['corpo'], 'class="buttonsBottomTop frameworkBotoes"') !== false, 'a grade traz a barra');
exigir(strpos($logado['corpo'], 'LIMIT 0, 20') === false, 'o html nao executa o sql');

$menu = file_get_contents(dirname(__DIR__, 2) . '/src/hardness3/bibliotecas/menu.php');
exigir(is_string($menu) && preg_match('/^\$menu\[\'Cadastros\'\]\[\'&nbsp;&nbsp;> Certificados\'\]\[7\].*\'\\/fx\\/cad\\/cad007\\/\'/m', $menu) === 1, 'o menu abre o certificado com a permissao 7');
