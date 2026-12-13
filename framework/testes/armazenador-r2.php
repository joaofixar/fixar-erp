<?php

// O armazenador do bucket do ERP no Cloudflare R2 (ADR 0032), sem falar com o Cloudflare. A
// assinatura é a S3 v4, conferida contra os exemplos da documentação da AWS ("Authenticating
// Requests: Using the Authorization Header" e "Using Query Parameters"). O pedido HTTP passa por
// um transporte de mentira que responde o que o R2 responderia.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Arquivo\AssinaturaS3;
use Fx\Framework\Arquivo\R2;

$assinatura = new AssinaturaS3('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');
$momento = gmmktime(0, 0, 0, 5, 24, 2013);
$vazio = hash('sha256', '');

// Exemplo GET Object, com Range, assinado no cabeçalho.
$cabecalhos = $assinatura->cabecalhos('GET', 'examplebucket.s3.amazonaws.com', '/test.txt', $vazio, $momento, array('Range' => 'bytes=0-9'));
exigir(($cabecalhos['Authorization'] ?? '') === 'AWS4-HMAC-SHA256 Credential=AKIAIOSFODNN7EXAMPLE/20130524/us-east-1/s3/aws4_request,'
    . 'SignedHeaders=host;range;x-amz-content-sha256;x-amz-date,Signature=f0e8bdb87c964420e857bd35b5d6ed310bd44f0170aba48dd91039c6036bdb41', 'a assinatura no cabeçalho é a do exemplo da AWS: ' . json_encode($cabecalhos));
exigir(($cabecalhos['x-amz-date'] ?? '') === '20130524T000000Z' && ($cabecalhos['x-amz-content-sha256'] ?? '') === $vazio && ($cabecalhos['Range'] ?? '') === 'bytes=0-9', 'os cabeçalhos assinados vão no pedido: ' . json_encode($cabecalhos));

// Exemplo do endereço pré-assinado: GET por 86400 segundos.
$endereco = $assinatura->endereco('examplebucket.s3.amazonaws.com', '/test.txt', 86400, $momento);
exigir($endereco === 'https://examplebucket.s3.amazonaws.com/test.txt?X-Amz-Algorithm=AWS4-HMAC-SHA256'
    . '&X-Amz-Credential=AKIAIOSFODNN7EXAMPLE%2F20130524%2Fus-east-1%2Fs3%2Faws4_request&X-Amz-Date=20130524T000000Z'
    . '&X-Amz-Expires=86400&X-Amz-SignedHeaders=host&X-Amz-Signature=aeeed9bbccd4d02ee5c0109b86d86835f995330da4c265957d157751f604d404', 'o endereço pré-assinado é o do exemplo da AWS: ' . $endereco);

// O ambiente: sem uma das FX_R2_* obrigatórias, não há armazenador.
$ambiente = array('FX_R2_CONTA' => 'conta1', 'FX_R2_CHAVE' => 'chave', 'FX_R2_SEGREDO' => 'segredo', 'FX_R2_BUCKET' => 'fixar-erp');
exigir(R2::doAmbiente(array()) === null, 'sem as variáveis, nenhum armazenador');
foreach (array_keys($ambiente) as $falta) {
    exigir(R2::doAmbiente(array_diff_key($ambiente, array($falta => ''))) === null, 'sem ' . $falta . ', nenhum armazenador');
}
exigir(R2::doAmbiente(array('FX_R2_CONTA' => 'conta/../x') + $ambiente) === null, 'a conta entra no host: só letras e números');

// O pedido: path-style no host da conta, com o prefixo do ambiente antes da chave.
$pedidos = array();
$respostas = array();
$transporte = static function (string $metodo, string $url, array $cabecalhos, string $corpo) use (&$pedidos, &$respostas): int {
    $pedidos[] = array('metodo' => $metodo, 'url' => $url, 'cabecalhos' => $cabecalhos, 'corpo' => $corpo);
    return array_shift($respostas) ?? 0;
};
$r2 = R2::doAmbiente($ambiente + array('FX_R2_PREFIXO' => 'producao'), $transporte);
$base = 'https://conta1.r2.cloudflarestorage.com/fixar-erp/producao/usuarios/7/avatar.webp';

$respostas = array(200);
exigir($r2->guardar('usuarios/7/avatar.webp', 'RIFF', 'image/webp') === true, 'o 200 do PUT é gravado');
$put = $pedidos[0];
exigir($put['metodo'] === 'PUT' && $put['url'] === $base && $put['corpo'] === 'RIFF' && ($put['cabecalhos']['Content-Type'] ?? '') === 'image/webp'
    && ($put['cabecalhos']['x-amz-content-sha256'] ?? '') === hash('sha256', 'RIFF') && str_contains($put['cabecalhos']['Authorization'] ?? '', '/auto/s3/aws4_request,SignedHeaders=content-type;host;'), 'o PUT vai assinado, na região auto do R2: ' . json_encode($put));
foreach (array(500, 403, 0) as $status) {
    $respostas = array($status);
    exigir($r2->guardar('usuarios/7/avatar.webp', 'RIFF', 'image/webp') === false, 'o ' . $status . ' do PUT não é gravado');
}

$pedidos = array();
$respostas = array(204, 404, 500);
exigir($r2->apagar('usuarios/7/avatar.webp') === true && $r2->apagar('usuarios/7/avatar.webp') === true && $r2->apagar('usuarios/7/avatar.webp') === false, 'o DELETE: 204 e 404 apagaram, 500 não');
exigir($pedidos[0]['metodo'] === 'DELETE' && $pedidos[0]['url'] === $base, 'o DELETE vai na chave: ' . json_encode($pedidos[0]));

$pedidos = array();
$respostas = array(200, 404, 0);
exigir($r2->existe('usuarios/7/avatar.webp') === true && $r2->existe('usuarios/7/avatar.webp') === false && $r2->existe('usuarios/7/avatar.webp') === false, 'o HEAD: 200 existe; 404 ou sem resposta, não');
exigir($pedidos[0]['metodo'] === 'HEAD' && $pedidos[0]['url'] === $base, 'o HEAD vai na chave: ' . json_encode($pedidos[0]));

$endereco = $r2->endereco('usuarios/7/avatar.webp', 3600);
exigir(str_starts_with($endereco, $base . '?X-Amz-Algorithm=AWS4-HMAC-SHA256&X-Amz-Credential=chave%2F') && str_contains($endereco, '&X-Amz-Expires=3600&') && str_contains($endereco, '%2Fauto%2Fs3%2Faws4_request'), 'o endereço temporário é pré-assinado: ' . $endereco);

$sem = R2::doAmbiente($ambiente, $transporte);
$pedidos = array();
$respostas = array(200);
$sem->guardar('usuarios/7/avatar.webp', 'RIFF', 'image/webp');
exigir($pedidos[0]['url'] === 'https://conta1.r2.cloudflarestorage.com/fixar-erp/usuarios/7/avatar.webp', 'sem prefixo, a chave fica na raiz do bucket: ' . $pedidos[0]['url']);
