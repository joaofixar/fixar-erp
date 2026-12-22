<?php

// A faixa da área de trabalho (publico/area.php) monta o aviso: o nome de quem está na sessão entra
// no lugar de [NOME_USUARIO] como texto, e o nome da imagem como endereço, nunca como HTML ou CSS.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';
require_once dirname(__DIR__) . '/publico/area.php';

$texto = \hardness\fxTextoAviso('<p>Olá, [NOME_USUARIO]!</p>', '<img src=x onerror=alert(1)> & "Ana"');
exigir($texto === '<p>Olá, &lt;img src=x onerror=alert(1)&gt; &amp; &quot;Ana&quot;!</p>', 'o nome entra escapado no aviso: ' . $texto);

$url = \hardness\fxUrlImagemAviso('https://erp/', 'hardness3/', 'fixar', 'natal (1).png');
exigir($url === 'https://erp/hardness3/dados_usuarios/fixar/imagens/avisos/natal%20%281%29.png', 'o nome da imagem vai codificado no endereço: ' . $url);
$html = \hardness\fxHtmlArea(array(array('texto' => '<p>x</p>', 'imagem' => "https://erp/a.png');background:url('//mal")), array());
exigir(str_contains($html, 'style="background-image:url(&quot;https://erp/a.png%27%29;background:url%28%27//mal&quot;)"'), 'o endereço do fundo fica entre aspas e não fecha o url(): ' . $html);

echo "ok\n";
