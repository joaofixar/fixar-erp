<?php

/**
 * Confere que um arquivo legível tem o mesmo fluxo do arquivo de origem.
 *
 * Uso: php ferramentas/deofuscar/conferir.php <origem> <legivel>
 *
 * Compara função por função pelo grafo de fluxo. Serve para qualquer par de
 * arquivos, inclusive um legível editado à mão ou vindo de outra ferramenta.
 */

declare(strict_types=1);

use Fixar\Ferramentas\Deofuscar\Deofuscador;

require __DIR__ . '/vendor/autoload.php';

ini_set('memory_limit', '2G');
ini_set('zend.max_allowed_stack_size', '-1');

if ($argc < 3) {
    fwrite(STDERR, "Uso: php conferir.php <origem> <legivel>\n");
    exit(2);
}
$origem = file_get_contents($argv[1]);
$legivel = file_get_contents($argv[2]);
if ($origem === false || $legivel === false) {
    fwrite(STDERR, "Não leu um dos arquivos\n");
    exit(2);
}
$motivo = null;
if (Deofuscador::conferir($origem, $legivel, $motivo)) {
    echo "ok {$argv[2]}\n";
    exit(0);
}
echo "DIFERE {$argv[2]}: {$motivo}\n";
exit(1);
