<?php

// As extensões que os dois composer.lock exigem têm de estar na imagem de produção: sem uma delas, o
// composer install do build sai com 2. O PHP do CI já traz quase todas e não acusa a falta.

$raiz = dirname(__DIR__, 2);
// O que a php:8.3-fpm já traz (php -m).
$tem = array('ctype', 'curl', 'date', 'dom', 'fileinfo', 'filter', 'hash', 'iconv', 'json', 'libxml', 'mbstring', 'openssl', 'pcre', 'reflection', 'simplexml', 'xml', 'xmlreader', 'xmlwriter', 'zlib');
if (preg_match('/docker-php-ext-install ([a-z0-9_ ]+)/', (string) file_get_contents($raiz . '/infra/docker/php/Dockerfile.prod'), $achado) !== 1) {
    fwrite(STDERR, "FALHOU: o Dockerfile.prod não instala extensões\n");
    exit(1);
}
$tem = array_merge($tem, explode(' ', trim($achado[1])));
$faltam = array();
foreach (array('framework', 'src/hardness3/bibliotecas/composer') as $pasta) {
    $trava = json_decode((string) file_get_contents($raiz . '/' . $pasta . '/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($trava['packages'] as $pacote) {
        foreach (array_keys($pacote['require'] ?? array()) as $exige) {
            if (str_starts_with($exige, 'ext-') && !in_array(strtolower(substr($exige, 4)), $tem, true)) {
                $faltam[] = $pasta . ': ' . $pacote['name'] . ' exige ' . $exige;
            }
        }
    }
}
if ($faltam !== array()) {
    fwrite(STDERR, "FALHOU: falta no docker-php-ext-install do Dockerfile.prod\n" . implode("\n", $faltam) . "\n");
    exit(1);
}
echo "ok\n";
