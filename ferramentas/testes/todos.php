<?php

// Roda todos os testes PHP do repositório, cada um no próprio processo (as telas de teste
// declaram classes e estado estático que colidiriam num processo só), e lista os que falharam.
//
//   php ferramentas/testes/todos.php           todos
//   php ferramentas/testes/todos.php cfop xml  só os arquivos com um destes trechos no caminho
//
// Sai com 1 se algum falhou. Os testes de navegador (node --test testes/*.mjs) ficam de fora.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$raiz = dirname(__DIR__, 2);
$filtros = array_slice($argv, 1);
$arquivos = array_merge(
    glob($raiz . '/framework/testes/*.php') ?: array(),
    glob($raiz . '/backend/testes/*.php') ?: array(),
    glob($raiz . '/ferramentas/testes/*.php') ?: array(),
);
$arquivos = array_values(array_filter($arquivos, static function (string $arquivo) use ($filtros): bool {
    if (realpath($arquivo) === realpath(__FILE__)) {
        return false;
    }
    if ($filtros === array()) {
        return true;
    }
    foreach ($filtros as $filtro) {
        if (str_contains($arquivo, $filtro)) {
            return true;
        }
    }
    return false;
}));
if ($arquivos === array()) {
    fwrite(STDERR, "Nenhum teste com: " . implode(', ', $filtros) . "\n");
    exit(1);
}

$falhas = array();
$inicio = microtime(true);
foreach ($arquivos as $arquivo) {
    $nome = substr($arquivo, strlen($raiz) + 1);
    $processo = proc_open(array(PHP_BINARY, $arquivo), array(1 => array('pipe', 'w'), 2 => array('redirect', 1)), $canos, $raiz);
    $saida = is_resource($processo) ? (string) stream_get_contents($canos[1]) : 'não foi possível rodar';
    $codigo = is_resource($processo) ? proc_close($processo) : 1;
    if ($codigo === 0) {
        echo '.';
        continue;
    }
    echo 'F';
    $falhas[$nome] = trim($saida) === '' ? 'saiu com ' . $codigo . ', sem mensagem' : trim($saida);
}

printf("\n%d teste(s) em %.1fs, %d falha(s).\n", count($arquivos), microtime(true) - $inicio, count($falhas));
foreach ($falhas as $nome => $saida) {
    echo "\nFALHOU {$nome}\n";
    // A falha costuma estar no fim; uma saída longa (um var_dump) não toma a tela.
    $linhas = explode("\n", $saida);
    echo '  ' . implode("\n  ", array_slice($linhas, -15)) . "\n";
}
exit($falhas === array() ? 0 : 1);
