<?php

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow', true);
header('Cache-Control: no-store');

$css = '/fx/porta.css?v=' . filemtime(__DIR__ . '/porta.css');
$js = '/fx/porta.js?v=' . filemtime(__DIR__ . '/porta.js');
$tema = '/fx/tema.css?v=' . filemtime(__DIR__ . '/tema.css');
// O ícone é declarado para o navegador não pedir /favicon.ico por conta própria. No Apache esse
// pedido saía sem cookie, caía no index do Hardness e voltava com outro PHPSESSID, trocando a
// sessão do login por uma vazia (testes/a-porta-nao-perde-a-sessao.mjs). Os arquivos de /fx/
// são servidos pelo nginx sem PHP.
echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Entrar</title>
<link rel="icon" href="/fx/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/fx/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/fx/apple-touch-icon.png">
<script>
// O tema e a cor de destaque que a pessoa escolheu no shell (frontend/src/shell/estado.ts),
// postos antes de pintar para a porta não piscar no claro. Sem escolha, o claro e o azul.
(function () {
  try {
    var raiz = document.documentElement;
    var tema = localStorage.getItem("fx-tema") || "";
    var escuro = tema === "escuro" || (tema === "sistema" && window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches);
    raiz.setAttribute("data-fx-tema", escuro ? "escuro" : "claro");
    var acento = localStorage.getItem("fx-acento") || "";
    if (/^(rosa|violeta|petroleo|grafite)$/.test(acento)) raiz.setAttribute("data-fx-acento", acento);
  } catch (e) {}
})();
</script>
<link rel="stylesheet" href="{$css}">
<link rel="stylesheet" href="{$tema}">
</head>
<body data-fx-passo="12" style="margin:0">
<div id="porta" data-fx-react>
<form id="form-login">
<input id="login-user" name="login" type="text" autocomplete="username">
<input id="login-password" name="senha" type="password" autocomplete="current-password">
<button type="submit">Entrar</button>
</form>
</div>
<script src="{$js}"></script>
</body>
</html>
HTML;
