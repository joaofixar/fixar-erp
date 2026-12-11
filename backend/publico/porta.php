<?php

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow', true);
header('Cache-Control: no-store');

echo <<<'HTML'
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Entrar</title>
<link rel="stylesheet" href="/fx/porta.css">
<link rel="stylesheet" href="/fx/tema.css">
</head>
<body data-fx-passo="12" style="margin:0">
<div id="porta" data-fx-react>
<form id="form-login">
<input id="login-user" name="login" type="text" autocomplete="username">
<input id="login-password" name="senha" type="password" autocomplete="current-password">
<button type="submit">Entrar</button>
</form>
</div>
<script src="/fx/porta.js"></script>
</body>
</html>
HTML;
