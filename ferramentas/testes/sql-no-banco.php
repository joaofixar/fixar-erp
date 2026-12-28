<?php

// Pede ao MariaDB para preparar cada SQL que os testes montaram com o BancoFalso, que aceita qualquer coluna.
// PREPARE confere tabela, coluna, junção e sintaxe sem executar: serve a Base local, e nada é lido nem gravado.
//
//   FX_SQL_CAPTURA=/tmp/sql.jsonl php ferramentas/testes/todos.php
//   php ferramentas/testes/sql-no-banco.php /tmp/sql.jsonl servidor usuario senha base
//
// Sai com 1 se o banco recusar algum. SQL de caminho sem teste não aparece aqui.

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if ($argc < 6) {
    // O todos.php roda esta pasta inteira: sem a captura não há o que conferir.
    echo "pulado (uso: sql-no-banco.php captura servidor usuario senha base)\n";
    exit(0);
}
mysqli_report(MYSQLI_REPORT_OFF);
$banco = new mysqli($argv[2], $argv[3], $argv[4], $argv[5]);
$vistos = array();
$recusados = array();
foreach (new SplFileObject($argv[1]) as $linha) {
    $registro = json_decode((string) $linha, true);
    if (!is_array($registro)) {
        continue;
    }
    [$teste, $sql] = $registro;
    // O mesmo comando com outro valor é o mesmo comando.
    $forma = (string) preg_replace(array("/'(?:[^'\\\\]|\\\\.|'')*'/", '/\b\d+\b/'), array("''", '0'), $sql);
    // X000 e T999 são tabelas inventadas pelos testes do motor; a D034 do banco-falso também.
    if (preg_match('/\bX\d{3}A?\b|\bT999\b/', $sql) || $teste === 'banco-falso-poe-os-valores.php' || isset($vistos[$forma]) || trim($sql) === ''
        || preg_match('/^\s*(START|COMMIT|ROLLBACK)\b/i', $sql)) {
        continue;
    }
    $vistos[$forma] = true;
    $preparado = $banco->prepare($sql);
    if ($preparado === false) {
        $recusados[$banco->errno . ' ' . $banco->error][] = $teste . ': ' . mb_substr((string) preg_replace('/\s+/', ' ', $sql), 0, 260);
    } else {
        $preparado->close();
    }
}
foreach ($recusados as $erro => $onde) {
    echo $erro . "\n    " . implode("\n    ", $onde) . "\n";
}
printf("%d comando(s) distinto(s), %d recusado(s).\n", count($vistos), array_sum(array_map('count', $recusados)));
exit($recusados === array() ? 0 : 1);
