<?php

// CSRF: o envio (POST) só passa quando o navegador diz que veio do próprio site. Leitura (GET)
// e cliente sem navegador (curl, sem Sec-Fetch-Site nem Origin) passam.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Rota\Origem;

function exigir($ok, $mensagem)
{
    if (!$ok) {
        fwrite(STDERR, "FALHOU: {$mensagem}\n");
        exit(1);
    }
}

$post = static fn (array $cabecalhos): ?string => Origem::recusa(array('REQUEST_METHOD' => 'POST', 'HTTP_HOST' => 'erp.fixar.com.br') + $cabecalhos);

exigir($post(array('HTTP_SEC_FETCH_SITE' => 'same-origin')) === null, 'o proprio site grava');
exigir($post(array('HTTP_SEC_FETCH_SITE' => 'cross-site', 'HTTP_ORIGIN' => 'https://erp.fixar.com.br')) === Origem::RECUSA, 'outro site e recusado, mesmo com Origin forjavel ao lado');
exigir($post(array('HTTP_SEC_FETCH_SITE' => 'same-site')) === Origem::RECUSA, 'subdominio vizinho tambem e outro site');
exigir($post(array('HTTP_SEC_FETCH_SITE' => 'none')) === null, 'digitado pela pessoa passa');

// Navegador antigo, sem Sec-Fetch-Site: vale o Origin.
exigir($post(array('HTTP_ORIGIN' => 'https://erp.fixar.com.br')) === null, 'Origin do proprio host passa');
exigir($post(array('HTTP_ORIGIN' => 'https://ERP.fixar.com.br')) === null, 'host sem diferenca de caixa');
exigir($post(array('HTTP_ORIGIN' => 'https://malicioso.com')) === Origem::RECUSA, 'Origin de outro host e recusado');
exigir($post(array('HTTP_ORIGIN' => 'https://erp.fixar.com.br.malicioso.com')) === Origem::RECUSA, 'host que so comeca igual e recusado');
exigir($post(array('HTTP_ORIGIN' => 'null')) === Origem::RECUSA, 'Origin null (sandbox, arquivo) e recusado');
exigir(Origem::recusa(array('REQUEST_METHOD' => 'POST', 'HTTP_HOST' => 'web:80', 'HTTP_X_FORWARDED_HOST' => 'erp.fixar.com.br', 'HTTP_ORIGIN' => 'https://erp.fixar.com.br')) === null, 'atras do proxy vale o X-Forwarded-Host');
exigir(Origem::recusa(array('REQUEST_METHOD' => 'POST', 'HTTP_HOST' => '127.0.0.1:8080', 'HTTP_ORIGIN' => 'http://127.0.0.1:8080')) === null, 'a porta faz parte do host');
exigir(Origem::recusa(array('REQUEST_METHOD' => 'POST', 'HTTP_HOST' => '127.0.0.1:8080', 'HTTP_ORIGIN' => 'http://127.0.0.1:9999')) === Origem::RECUSA, 'outra porta e outra origem');

exigir($post(array()) === null, 'sem navegador (curl) passa: nao leva a sessao de ninguem');
exigir(Origem::recusa(array('REQUEST_METHOD' => 'GET', 'HTTP_SEC_FETCH_SITE' => 'cross-site')) === null, 'leitura de outro site passa: o GET nao grava');

echo "ok\n";
