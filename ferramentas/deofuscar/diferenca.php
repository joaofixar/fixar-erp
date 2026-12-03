<?php

/**
 * Mostra em PHP legível o que mudou entre duas versões ofuscadas do mesmo arquivo.
 *
 * Uso: php ferramentas/deofuscar/diferenca.php <antes> <depois>
 *
 * A publicação troca os rótulos do goto a cada versão, então o diff dos dois
 * arquivos ofuscados não se lê. Aqui cada lado é reescrito e conferido antes
 * de comparar. Serve para portar à mão, para framework/, o que a publicação
 * mudou num arquivo do core que a Fixar assumiu.
 *
 * Sai com 0 se as duas versões são iguais em claro, 1 se diferem e 2 se
 * alguma delas não passou na conferência.
 */

declare(strict_types=1);

use Fixar\Ferramentas\Deofuscar\Deofuscador;

require __DIR__ . '/vendor/autoload.php';

ini_set('memory_limit', '2G');
ini_set('zend.max_allowed_stack_size', '-1');

if ($argc < 3) {
    fwrite(STDERR, "Uso: php diferenca.php <antes> <depois>\n");
    exit(2);
}

$pasta = sys_get_temp_dir() . '/fx-diferenca-' . getmypid();
if (!is_dir($pasta)) {
    mkdir($pasta, 0777, true);
}

$claros = [];
foreach (['antes' => $argv[1], 'depois' => $argv[2]] as $lado => $origem) {
    $codigo = file_get_contents($origem);
    if ($codigo === false) {
        fwrite(STDERR, "Não leu {$origem}\n");
        exit(2);
    }
    $legivel = (new Deofuscador())->arquivo($codigo);
    $motivo = null;
    if (!Deofuscador::conferir($codigo, $legivel, $motivo)) {
        fwrite(STDERR, "A conferência de {$origem} falhou: {$motivo}\n");
        exit(2);
    }
    $claros[$lado] = "{$pasta}/{$lado}.php";
    file_put_contents($claros[$lado], $legivel);
}

passthru(
    'git --no-pager diff --no-index --no-color -- '
    . escapeshellarg($claros['antes']) . ' ' . escapeshellarg($claros['depois']),
    $saida
);
unlink($claros['antes']);
unlink($claros['depois']);
rmdir($pasta);
exit($saida === 0 ? 0 : 1);
