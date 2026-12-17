<?php

// A imagem de uma assinatura de e-mail (Fx\Dominio\Usuario\ImagemDeAssinatura), pública e sem
// sessão: quem pede é o leitor de e-mail de quem recebeu. Responde 302 para o endereço temporário
// do bucket do ERP; o nome é o sha256 do conteúdo, então não se adivinha nem muda.

foreach (array('/backend/autoload.php', dirname(__DIR__) . '/autoload.php') as $caminhoAutoload) {
    if (is_file($caminhoAutoload)) {
        require_once $caminhoAutoload;
        break;
    }
}

use Fx\Dominio\Usuario\ImagemDeAssinatura;
use Fx\Framework\Arquivo\R2;

$chave = is_string($_GET['chave'] ?? null) ? $_GET['chave'] : '';
$armazem = R2::doAmbiente(getenv());
header('X-Content-Type-Options: nosniff');
if (!ImagemDeAssinatura::chaveAceita($chave) || $armazem === null || !$armazem->existe($chave)) {
    http_response_code(404);
    return;
}
// O endereço vale 1 hora; o redirecionamento fica 50 minutos em cache (Gmail e Cloudflare guardam).
header('Cache-Control: public, max-age=3000');
header('Location: ' . $armazem->endereco($chave, 3600), true, 302);
