<?php

// O @ui-sdk/react usa partes internas do @ui-sdk/core: com versões diferentes, o build e os tipos passam, mas a tela
// quebra ao montar e fica em branco. Confere o que o npm ci instala, em qualquer pasta do package-lock.json.

$raiz = dirname(__DIR__, 2);
$trava = json_decode((string) file_get_contents($raiz . '/frontend/package-lock.json'), true, 512, JSON_THROW_ON_ERROR);
$versoes = array();
foreach ($trava['packages'] as $pasta => $pacote) {
    if (preg_match('~node_modules/(@ui-sdk/(?:core|react))$~', $pasta, $achado) === 1) {
        $versoes[$achado[1]][] = $pacote['version'];
    }
}
if (count($versoes) !== 2) {
    fwrite(STDERR, "FALHOU: o package-lock.json do frontend não tem o @ui-sdk/core e o @ui-sdk/react\n");
    exit(1);
}
if (count(array_unique(array_merge(...array_values($versoes)))) !== 1) {
    fwrite(STDERR, "FALHOU: o @ui-sdk/core e o @ui-sdk/react têm de estar na mesma versão\n");
    foreach ($versoes as $nome => $lista) {
        fwrite(STDERR, $nome . ' ' . implode(', ', $lista) . "\n");
    }
    exit(1);
}
echo "ok\n";
