<?php

/**
 * Reescreve em PHP legível um arquivo do Hardness ofuscado com goto.
 *
 * Uso: php ferramentas/deofuscar/deofuscar.php <origem> <destino>
 *
 * Depois de gravar, relê os dois arquivos e confere que o fluxo é o mesmo.
 * Sai com 1 se a conferência falha; o destino não deve ser usado nesse caso.
 */

declare(strict_types=1);

use Fixar\Ferramentas\Deofuscar\Deofuscador;

require __DIR__ . '/vendor/autoload.php';

ini_set('memory_limit', '2G');
ini_set('zend.max_allowed_stack_size', '-1');

if ($argc < 3) {
    fwrite(STDERR, "Uso: php deofuscar.php <origem> <destino>\n");
    exit(2);
}
[, $origem, $destino] = $argv;

$codigo = file_get_contents($origem);
if ($codigo === false) {
    fwrite(STDERR, "Não leu {$origem}\n");
    exit(2);
}

$d = new Deofuscador();
$legivel = $d->arquivo($codigo);
if (!is_dir(dirname($destino))) {
    mkdir(dirname($destino), 0777, true);
}
file_put_contents($destino, $legivel);

$r = $d->relatorio;
$motivo = null;
$confere = Deofuscador::conferir($codigo, $legivel, $motivo);
printf(
    "%s: %d estruturadas, %d retas, %d intactas, %d goto, conferência %s\n",
    $destino,
    $r['estruturadas'],
    $r['retas'],
    $r['intactas'],
    $r['gotos'],
    $confere ? 'ok' : 'FALHOU (' . $motivo . ')'
);
foreach ($r['avisos'] as $aviso) {
    echo "  - {$aviso}\n";
}
exit($confere ? 0 : 1);
