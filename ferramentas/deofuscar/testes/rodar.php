<?php

/**
 * Testes da ferramenta, por execução.
 *
 * Uso: php ferramentas/deofuscar/testes/rodar.php
 *
 * Para cada amostra em testes/amostras:
 *  1. roda a amostra;
 *  2. embaralha (cada lista vira goto em ordem sorteada) e roda: a saída tem de ser a mesma,
 *     o que prova que o grafo de fluxo descreve o que o PHP executa;
 *  3. deofusca o embaralhado e roda: a saída tem de ser a mesma e não pode sobrar goto;
 *  4. confere o deofuscado contra a amostra pelo grafo.
 */

declare(strict_types=1);

use Fixar\Ferramentas\Deofuscar\Deofuscador;

require __DIR__ . '/../vendor/autoload.php';

$tmp = sys_get_temp_dir() . '/fx-deofuscar-' . getmypid();
@mkdir($tmp);
$rodar = static function (string $codigo, string $nome) use ($tmp): string {
    $arq = "{$tmp}/{$nome}.php";
    file_put_contents($arq, $codigo);
    return (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($arq) . ' 2>&1');
};

$falhas = 0;
$passos = 0;
$conferir = static function (bool $ok, string $o_que) use (&$falhas, &$passos): void {
    $passos++;
    if (!$ok) {
        $falhas++;
        echo "FALHOU: {$o_que}\n";
    }
};

foreach (glob(__DIR__ . '/amostras/*.php') as $amostra) {
    $nome = basename($amostra, '.php');
    $codigo = file_get_contents($amostra);
    $esperado = $rodar($codigo, "{$nome}-0");
    $conferir($esperado !== '' && !str_contains($esperado, 'error'), "{$nome}: a amostra roda");

    for ($semente = 1; $semente <= 8; $semente++) {
        mt_srand($semente);
        $embaralhado = (new Deofuscador(true))->arquivo($codigo);
        $conferir(str_contains($embaralhado, 'goto '), "{$nome}/{$semente}: o embaralhado tem goto");
        $conferir($rodar($embaralhado, "{$nome}-e{$semente}") === $esperado, "{$nome}/{$semente}: o embaralhado dá a mesma saída");

        $d = new Deofuscador();
        $legivel = $d->arquivo($embaralhado);
        $conferir($rodar($legivel, "{$nome}-l{$semente}") === $esperado, "{$nome}/{$semente}: o deofuscado dá a mesma saída");
        $conferir($d->relatorio['gotos'] === 0 && $d->relatorio['retas'] === 0 && $d->relatorio['intactas'] === 0,
            "{$nome}/{$semente}: sobrou goto. " . implode('; ', $d->relatorio['avisos']));
        $motivo = null;
        $conferir(Deofuscador::conferir($codigo, $legivel, $motivo), "{$nome}/{$semente}: o grafo do deofuscado é o da amostra ({$motivo})");
        $conferir(Deofuscador::conferir($embaralhado, $legivel, $motivo), "{$nome}/{$semente}: o grafo do deofuscado é o do embaralhado ({$motivo})");
        if ($semente === 1) {
            file_put_contents("{$tmp}/{$nome}-legivel.php", $legivel);
        }
    }

    // O comparador tem de recusar um fluxo diferente.
    $trocado = str_replace('$i % 2 == 0', '$i % 2 == 1', $codigo);
    if ($trocado !== $codigo) {
        $conferir(!Deofuscador::conferir($codigo, $trocado), "{$nome}: condição trocada tem de ser recusada");
    }
    $trocado = str_replace("\$out[] = \"fim{\$i}\";\n", '', $codigo);
    if ($trocado !== $codigo) {
        $conferir(!Deofuscador::conferir($codigo, $trocado), "{$nome}: comando retirado tem de ser recusado");
    }
    $trocado = str_replace('continue 2;', 'continue;', $codigo);
    if ($trocado !== $codigo) {
        $conferir(!Deofuscador::conferir($codigo, $trocado), "{$nome}: continue de outro nível tem de ser recusado");
    }
    // Sair do foreach de dentro não é o mesmo que pular para a próxima volta do de fora.
    $trocado = str_replace("                goto proxima;\n", "                goto acabou;\n", $codigo);
    if ($trocado !== $codigo) {
        $conferir(!Deofuscador::conferir($codigo, $trocado), "{$nome}: goto que sai do foreach para outro rótulo tem de ser recusado");
    }
    $trocado = str_replace("case 'botao':\n                goto depois;", "case 'botao':\n                goto padrao;", $codigo);
    if ($trocado !== $codigo) {
        $conferir(!Deofuscador::conferir($codigo, $trocado), "{$nome}: case apontado para outro bloco tem de ser recusado");
    }
}

echo $falhas === 0 ? "ok: {$passos} conferências\n" : "{$falhas} de {$passos} conferências falharam\n";
echo "saídas em {$tmp}\n";
exit($falhas === 0 ? 0 : 1);
