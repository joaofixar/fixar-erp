<?php

// O campo 'html' (editor de texto formatado): antes de gravar, só ficam marcas, atributos e estilos
// da lista; script, eventos, javascript: e imagens fora de http(s) somem; o que não cabe no latin1
// vira entidade.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Formulario\Html;

function exigir($ok, $mensagem)
{
    if (!$ok) {
        fwrite(STDERR, "FALHOU: {$mensagem}\n");
        exit(1);
    }
}

exigir(Html::limpar('') === '' && Html::limpar('<p></p>') === '', 'vazio grava vazio');

$bom = '<p style="text-align: center"><strong>Ana</strong> <em>Vendas</em></p><p><img src="https://erp.fixar.com.br/fx/imagem/assinaturas/' . str_repeat('a', 64) . '.png" width="200" alt="Logo"></p>';
$limpo = Html::limpar($bom);
exigir(str_contains($limpo, '<strong>Ana</strong>') && str_contains($limpo, 'text-align: center') && str_contains($limpo, 'width="200"') && str_contains($limpo, 'alt="Logo"'), 'o que o editor produz passa: ' . $limpo);

$mau = '<p onclick="x()">Oi<script>alert(1)</script></p><a href="javascript:alert(1)">a</a><img src="data:image/png;base64,AAA"><img src="x" onerror="y()"><iframe src="https://x"></iframe><p style="background: url(https://x); color: red">c</p>';
$limpo = Html::limpar($mau);
foreach (array('onclick', 'script', 'alert', 'javascript', 'data:', 'onerror', 'iframe', 'url(', '<img') as $proibido) {
    exigir(!str_contains($limpo, $proibido), 'some ' . $proibido . ': ' . $limpo);
}
exigir(str_contains($limpo, 'color: red') && str_contains($limpo, '<p>Oi</p>'), 'o resto fica: ' . $limpo);

$link = Html::limpar('<a href="https://fixar.com.br" target="_blank">site</a> <a href="mailto:a@b.c">e-mail</a>');
exigir(str_contains($link, 'rel="noopener"') && str_contains($link, 'href="mailto:a@b.c"'), 'links http, mailto, com noopener: ' . $link);

$word = Html::limpar('<font face="Arial"><o:p>Texto — ✓</o:p></font>');
exigir(!str_contains($word, 'o:p') && str_contains($word, 'Texto') && preg_match('/[\x{100}-\x{10FFFF}]/u', $word) !== 1, 'marca desconhecida (o:p) sai e fica o texto, sem caractere fora do latin1: ' . $word);

// O texto que o nicEdit do Hardness gravou (os rodapés da C004) mantém cor, tamanho, fonte e alinhamento.
$nic = Html::limpar('<div align="center"><font color="#ff0000" size="4" face="Arial">Obrigado</font> <sub>1</sub><strike>x</strike></div>');
exigir($nic === '<div align="center"><font color="#ff0000" size="4" face="Arial">Obrigado</font> <sub>1</sub><strike>x</strike></div>', 'o HTML do nicEdit fica: ' . $nic);
$nic = Html::limpar('<font color="red;background:url(x)" size="9" face="x<y">t</font>');
exigir($nic === '<font>t</font>', 'os atributos do font só passam conferidos: ' . $nic);

echo "ok\n";

